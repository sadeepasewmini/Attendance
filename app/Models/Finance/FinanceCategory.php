<?php

namespace App\Models\Finance;

use App\Services\Finance\MonthlyProfitAndLossService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceCategory extends Model
{
    protected $fillable = [
        'name',
        'type',
        'code',
        'is_system',
        'description',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::created(function (FinanceCategory $category) {
            app(MonthlyProfitAndLossService::class)->syncCategoryCreated($category);
        });

        static::updated(function (FinanceCategory $category) {
            $oldName = (string) ($category->getOriginal('name') ?: $category->name);
            app(MonthlyProfitAndLossService::class)->syncCategoryUpdated($category, $oldName);
        });

        static::deleted(function (FinanceCategory $category) {
            app(MonthlyProfitAndLossService::class)->syncCategoryDeleted($category);
        });
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FinanceTransaction::class, 'category_id');
    }
}
