<?php

namespace App\Http\Controllers;

use App\Exports\ResourceExport;
use App\Imports\ResourceImport;
use App\Support\DriverScope;
use App\Support\Resources;
use Illuminate\Support\Facades\DB;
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
        if ($resource === 'orders') {
            DriverScope::scopeOrders($query, auth()->user());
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
        if ($resource === 'orders' && DriverScope::isDriverOnly(auth()->user())) {
            abort_unless(auth()->user()->driver_id, 403);
            $data['driver_id'] = auth()->user()->driver_id;
        }
        $model = $cfg['model'];
        if ($resource === 'orders') {
            $item = $this->createOrderWithStatus($data);
        } else {
            $item = $model::create($data);
        }
        $this->afterSave($request, $resource, $item);
        return redirect()->route('erp.index', $resource)->with('success', 'تمت الإضافة بنجاح.');
    }

    public function edit(string $resource, int $id)
    {
        $cfg = $this->cfg($resource);
        $this->authorizeWrite($cfg);
        abort_if(!empty($cfg['readonly']), 403);
        $item = $cfg['model']::findOrFail($id);
        if ($resource === 'orders') {
            DriverScope::authorizeOrder(auth()->user(), $item);
        }
        return view('erp.form', compact('cfg', 'resource', 'item'));
    }

    public function update(Request $request, string $resource, int $id)
    {
        $cfg = $this->cfg($resource);
        $this->authorizeWrite($cfg);
        abort_if(!empty($cfg['readonly']), 403);
        $item = $cfg['model']::findOrFail($id);
        if ($resource === 'orders') {
            DriverScope::authorizeOrder(auth()->user(), $item);
        }
        $data = $this->validated($request, $cfg, $item, $resource);
        if ($resource === 'orders' && DriverScope::isDriverOnly(auth()->user())) {
            // A driver can never reassign an order away from themselves.
            $data['driver_id'] = auth()->user()->driver_id;
        }
        if ($resource === 'orders' && array_key_exists('status', $data) && $data['status'] !== $item->status) {
            $newStatus = $data['status'];
            unset($data['status']);
            try {
                DB::transaction(function () use ($item, $data, $newStatus) {
                    $item->update($data);
                    app(\App\Services\OrderService::class)
                        ->changeStatus($item->fresh(), $newStatus, auth()->id());
                });
            } catch (\InvalidArgumentException $e) {
                return back()->withErrors(['status' => $e->getMessage()])->withInput();
            }
            $item->refresh();
        } else {
            $item->update($data);
        }
        $this->afterSave($request, $resource, $item);
        return redirect()->route('erp.index', $resource)->with('success', 'تم التعديل بنجاح.');
    }

    public function destroy(string $resource, int $id)
    {
        $cfg = $this->cfg($resource);
        $this->authorizeWrite($cfg);
        abort_if(!empty($cfg['readonly']), 403);
        $item = $cfg['model']::findOrFail($id);
        if ($resource === 'orders') {
            DriverScope::authorizeOrder(auth()->user(), $item);
        }
        if ($resource === 'merchants' && $item->hasRelatedRecords()) {
            return back()->withErrors(['delete' => 'لا يمكن حذف تاجر له طلبات أو تسويات أو مرتجعات أو قيود مالية مرتبطة. عطّل التاجر بدلًا من حذفه حفاظًا على السجلات المحاسبية.']);
        }
        try {
            $item->delete();
        } catch (\Illuminate\Database\QueryException|\DomainException $e) {
            return back()->withErrors(['delete' => 'لا يمكن حذف هذا السجل لوجود سجلات مرتبطة به.']);
        }
        return redirect()->route('erp.index', $resource)->with('success', 'تم الحذف.');
    }

    public function export(string $resource)
    {
        $cfg = $this->cfg($resource);
        $this->authorizeView($cfg);
        return Excel::download(new ResourceExport($cfg, $resource, auth()->user()), $resource . '.xlsx');
    }

    public function import(Request $request, string $resource)
    {
        $cfg = $this->cfg($resource);
        $this->authorizeWrite($cfg);
        abort_if(DriverScope::isDriverOnly(auth()->user()), 403);
        abort_unless(!empty($cfg['importable']), 403);
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,csv,txt']]);
        Excel::import(new ResourceImport($resource, $cfg), $request->file('file'));
        return redirect()->route('erp.index', $resource)->with('success', 'تم الاستيراد بنجاح.');
    }

    /**
     * Create an order and walk it to the requested initial status through
     * OrderService, so delivery accounting and status history always run.
     */
    private function createOrderWithStatus(array $data)
    {
        $target = $data['status'] ?? 'new';
        $data['status'] = 'new';
        return DB::transaction(function () use ($data, $target) {
            $order = \App\Models\Order::create($data);
            \App\Models\OrderStatusHistory::create([
                'order_id' => $order->id,
                'old_status' => null,
                'new_status' => 'new',
                'user_id' => auth()->id(),
                'is_demo' => (bool) $order->is_demo,
            ]);
            if ($target !== 'new') {
                app(\App\Services\OrderService::class)->transitionTo($order, $target, auth()->id());
            }
            return $order->fresh();
        });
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
            // A new account must get an explicit password; on edit, blank means "keep current".
            $isUserPassword = $resource === 'users' && $name === 'password';
            $rule = [(!empty($field['required']) || ($isUserPassword && !$item)) ? 'required' : 'nullable'];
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
                // Edit with blank password: keep the current one. Creation
                // never reaches here blank (required rule above); no fallback.
                unset($data['password']);
            }
        }
        return array_filter($data, fn ($v) => $v !== '');
    }

    private function afterSave(Request $request, string $resource, $item): void
    {
        if ($resource === 'users' && $request->filled('role')) {
            $item->syncRoles([$request->input('role')]);
        }
        if ($resource === 'orders' && $item->wasRecentlyCreated && !$item->histories()->exists()) {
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
