<?php

namespace App\Http\Controllers;

use App\Exports\ResourceExport;
use App\Imports\ResourceImport;
use App\Support\Resources;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class ResourceController extends Controller
{
    private function cfg(string $resource): array
    {
        $cfg = Resources::get($resource);
        abort_if(!$cfg, 404);
        return $cfg;
    }

    private function authorizeView(array $cfg): void
    {
        abort_unless(auth()->user()->hasAnyRole($cfg['roles']), 403);
    }

    private function authorizeWrite(array $cfg): void
    {
        abort_unless(auth()->user()->hasAnyRole($cfg['write_roles']), 403);
    }

    public function index(Request $request, string $resource)
    {
        $cfg = $this->cfg($resource);
        $this->authorizeView($cfg);
        $model = $cfg['model'];
        $query = $model::query();
        if (!empty($cfg['with'])) {
            $query->with($cfg['with']);
        }
        if ($resource === 'orders' && auth()->user()->hasRole('Driver') && auth()->user()->driver_id) {
            $query->where('driver_id', auth()->user()->driver_id);
        }
        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($cfg, $search) {
                foreach ($cfg['search'] as $col) {
                    $q->orWhere($col, 'like', "%{$search}%");
                }
            });
        }
        foreach (array_keys($cfg['filters'] ?? []) as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }
        $items = $query->latest('id')->paginate(25)->withQueryString();
        return view('erp.index', compact('cfg', 'resource', 'items'));
    }

    public function create(string $resource)
    {
        $cfg = $this->cfg($resource);
        $this->authorizeWrite($cfg);
        abort_if(!empty($cfg['readonly']), 403);
        return view('erp.form', ['cfg' => $cfg, 'resource' => $resource, 'item' => null]);
    }

    public function store(Request $request, string $resource)
    {
        $cfg = $this->cfg($resource);
        $this->authorizeWrite($cfg);
        abort_if(!empty($cfg['readonly']), 403);
        $data = $this->validated($request, $cfg, null, $resource);
        if ($resource === 'settlements') {
            $merchant = \App\Models\Merchant::findOrFail($data['merchant_id']);
            try {
                app(\App\Services\MerchantSettlementService::class)->settle($merchant, $data['notes'] ?? null);
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['merchant_id' => $e->getMessage()])->withInput();
            }
            return redirect()->route('erp.index', $resource)->with('success', 'تمت التسوية بنجاح.');
        }
        $model = $cfg['model'];
        $item = $model::create($data);
        $this->afterSave($request, $resource, $item);
        return redirect()->route('erp.index', $resource)->with('success', 'تمت الإضافة بنجاح.');
    }

    public function edit(string $resource, int $id)
    {
        $cfg = $this->cfg($resource);
        $this->authorizeWrite($cfg);
        abort_if(!empty($cfg['readonly']), 403);
        $item = $cfg['model']::findOrFail($id);
        return view('erp.form', compact('cfg', 'resource', 'item'));
    }

    public function update(Request $request, string $resource, int $id)
    {
        $cfg = $this->cfg($resource);
        $this->authorizeWrite($cfg);
        abort_if(!empty($cfg['readonly']), 403);
        $item = $cfg['model']::findOrFail($id);
        $data = $this->validated($request, $cfg, $item, $resource);
        $item->update($data);
        $this->afterSave($request, $resource, $item);
        return redirect()->route('erp.index', $resource)->with('success', 'تم التعديل بنجاح.');
    }

    public function destroy(string $resource, int $id)
    {
        $cfg = $this->cfg($resource);
        $this->authorizeWrite($cfg);
        abort_if(!empty($cfg['readonly']), 403);
        $cfg['model']::findOrFail($id)->delete();
        return redirect()->route('erp.index', $resource)->with('success', 'تم الحذف.');
    }

    public function export(string $resource)
    {
        $cfg = $this->cfg($resource);
        $this->authorizeView($cfg);
        return Excel::download(new ResourceExport($cfg), $resource . '.xlsx');
    }

    public function import(Request $request, string $resource)
    {
        $cfg = $this->cfg($resource);
        $this->authorizeWrite($cfg);
        abort_unless(!empty($cfg['importable']), 403);
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,csv,txt']]);
        Excel::import(new ResourceImport($resource, $cfg), $request->file('file'));
        return redirect()->route('erp.index', $resource)->with('success', 'تم الاستيراد بنجاح.');
    }

    private function validated(Request $request, array $cfg, $item, string $resource): array
    {
        $rules = [];
        foreach ($cfg['fields'] as $field) {
            $name = $field['name'];
            if ($name === 'role') {
                $rules[$name] = ['nullable', Rule::in(array_keys($field['options']))];
                continue;
            }
            $rule = [(!empty($field['required']) && !($resource === 'users' && $name === 'password')) ? 'required' : 'nullable'];
            switch ($field['type']) {
                case 'money':
                case 'number':
                    $rule[] = 'numeric';
                    break;
                case 'date':
                    $rule[] = 'date';
                    break;
                case 'email':
                    $rule[] = 'email';
                    $rule[] = Rule::unique('users', 'email')->ignore($item?->id);
                    break;
                case 'select':
                    $rule[] = Rule::in(array_keys($field['options']));
                    break;
                case 'relation':
                    $rule[] = 'integer';
                    break;
                case 'boolean':
                    $rule = ['nullable', 'boolean'];
                    break;
                default:
                    $rule[] = 'string';
                    $rule[] = 'max:1000';
            }
            $rules[$name] = $rule;
        }
        $data = $request->validate($rules);
        foreach ($cfg['fields'] as $field) {
            if ($field['type'] === 'boolean') {
                $data[$field['name']] = $request->boolean($field['name']);
            }
        }
        unset($data['role']);
        if ($resource === 'users') {
            if (!empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
                if (!$item) {
                    $data['password'] = Hash::make('password');
                }
            }
        }
        return array_filter($data, fn ($v) => $v !== '');
    }

    private function afterSave(Request $request, string $resource, $item): void
    {
        if ($resource === 'users' && $request->filled('role')) {
            $item->syncRoles([$request->input('role')]);
        }
        if ($resource === 'orders' && $item->wasRecentlyCreated) {
            \App\Models\OrderStatusHistory::create([
                'order_id' => $item->id,
                'old_status' => null,
                'new_status' => $item->status,
                'user_id' => auth()->id(),
                'is_demo' => (bool) $item->is_demo,
            ]);
        }
    }
}
