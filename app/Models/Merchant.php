<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasCode;
use DomainException;
use Illuminate\Database\Eloquent\Model;

class Merchant extends Model
{
    use Auditable, HasCode;

    public const CODE_PREFIX = 'MCH';

    protected $guarded = [];

    protected $casts = ['is_demo' => 'boolean', 'is_active' => 'boolean', 'commission_value' => 'decimal:2', 'paid_amount' => 'decimal:2'];

    protected static function booted(): void
    {
        // Accounting history must survive: a merchant with any related
        // record can be deactivated, never deleted. The database foreign
        // keys enforce the same rule (restrictOnDelete).
        static::deleting(function (Merchant $merchant) {
            if ($merchant->hasRelatedRecords()) {
                throw new DomainException('لا يمكن حذف تاجر له سجلات مرتبطة. عطّل التاجر بدلًا من حذفه.');
            }
        });
    }

    public function hasRelatedRecords(): bool
    {
        return $this->orders()->exists()
            || $this->settlements()->exists()
            || $this->returns()->exists()
            || $this->transfers()->exists()
            || $this->treasuryTransactions()->exists();
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function settlements()
    {
        return $this->hasMany(MerchantSettlement::class);
    }

    public function returns()
    {
        return $this->hasMany(ReturnRecord::class);
    }

    public function transfers()
    {
        return $this->hasMany(Transfer::class);
    }

    public function treasuryTransactions()
    {
        return $this->hasMany(TreasuryTransaction::class);
    }
}
