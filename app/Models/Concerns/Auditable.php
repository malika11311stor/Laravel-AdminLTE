<?php
namespace App\Models\Concerns;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
trait Auditable {
    public static function bootAuditable(): void {
        static::created(fn ($m) => $m->writeAudit('إنشاء', null, $m->code ?? (string) $m->getKey()));
        static::updated(function ($m) {
            $changes = collect($m->getChanges())->except(['updated_at'])->keys()->implode(', ');
            if ($changes !== '') $m->writeAudit('تعديل', null, $changes);
        });
        static::deleted(fn ($m) => $m->writeAudit('حذف', $m->code ?? (string) $m->getKey(), null));
    }
    public function writeAudit(string $action, ?string $old, ?string $new): void {
        if (config('erp.audit_enabled', true) === false) return;
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'module' => class_basename(static::class),
            'reference_code' => $this->code ?? (string) $this->getKey(),
            'old_value' => $old,
            'new_value' => $new,
            'is_demo' => (bool) ($this->is_demo ?? false),
        ]);
    }
}
