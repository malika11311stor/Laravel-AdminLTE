<?php

namespace App\Imports;

use App\Models\Driver;
use App\Models\Merchant;
use App\Models\Zone;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ResourceImport implements ToCollection, WithHeadingRow
{
    public function __construct(private string $resource, private array $cfg)
    {
    }

    public function collection(Collection $rows): void
    {
        $model = $this->cfg['model'];
        $fieldNames = collect($this->cfg['fields'])->pluck('name')->all();
        foreach ($rows as $row) {
            $data = [];
            foreach ($fieldNames as $name) {
                if ($row->has($name) && $row->get($name) !== null && $row->get($name) !== '') {
                    $data[$name] = $row->get($name);
                }
            }
            // Friendly lookups for orders import by code/name.
            if ($this->resource === 'orders') {
                if (empty($data['merchant_id']) && $row->get('merchant_code')) {
                    $data['merchant_id'] = Merchant::where('code', $row->get('merchant_code'))->value('id');
                }
                if (empty($data['driver_id']) && $row->get('driver_code')) {
                    $data['driver_id'] = Driver::where('code', $row->get('driver_code'))->value('id');
                }
                if (empty($data['zone_id']) && $row->get('zone_code')) {
                    $data['zone_id'] = Zone::where('code', $row->get('zone_code'))->value('id');
                }
                $data['order_date'] = $data['order_date'] ?? now()->toDateString();
                $data['status'] = $data['status'] ?? 'new';
                $data['payment_method'] = $data['payment_method'] ?? 'cash';
                if (empty($data['merchant_id']) || empty($data['customer_name']) || empty($data['customer_phone'])) {
                    continue;
                }
            }
            if (empty($data)) {
                continue;
            }
            $model::create($data);
        }
    }
}
