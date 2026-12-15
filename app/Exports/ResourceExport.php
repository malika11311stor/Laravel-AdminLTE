<?php

namespace App\Exports;

use App\Models\User;
use App\Support\DriverScope;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ResourceExport implements FromCollection, WithHeadings
{
    public function __construct(private array $cfg, private ?string $resource = null, private ?User $user = null)
    {
    }

    public function headings(): array
    {
        return array_values($this->cfg['columns']);
    }

    public function collection(): Collection
    {
        $model = $this->cfg['model'];
        $query = $model::query();
        if (!empty($this->cfg['with'])) {
            $query->with($this->cfg['with']);
        }
        if ($this->resource === 'orders') {
            // A driver exports only their own orders, never everyone's.
            DriverScope::scopeOrders($query, $this->user);
        }
        return $query->latest('id')->get()->map(function ($item) {
            $row = [];
            foreach (array_keys($this->cfg['columns']) as $col) {
                $row[] = data_get($item, $col);
            }
            return $row;
        });
    }
}
