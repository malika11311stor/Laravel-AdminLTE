<?php
namespace App\Models\Concerns;
trait HasCode {
    public static function bootHasCode(): void {
        static::creating(function ($model) {
            if (empty($model->code) && defined(static::class.'::CODE_PREFIX')) {
                $prefix = static::CODE_PREFIX;
                $last = static::query()->where('code','like',$prefix.'-%')->orderByDesc('id')->value('code');
                $num = $last ? ((int) preg_replace('/\D/','',$last)) + 1 : 1;
                $model->code = $prefix.'-'.str_pad((string)$num, 4, '0', STR_PAD_LEFT);
            }
        });
    }
}
