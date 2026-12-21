<?php

namespace App\Models\Finance\Concerns;

use App\Models\Finance\Company;
use App\Models\Finance\Scopes\CompanyScope;
use App\Services\Finance\CompanyContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function ($model): void {
            $table = $model->getTable();
            if (! Schema::hasColumn($table, 'company_id')) {
                return;
            }

            if (empty($model->company_id)) {
                $companyId = CompanyContext::currentId();
                if ($companyId !== null) {
                    $model->company_id = $companyId;
                }
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function scopeWithoutCompanyScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope(CompanyScope::class);
    }
}
