<?php

namespace App\Models\Finance\Scopes;

use App\Services\Finance\CompanyContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Schema;

class CompanyScope implements Scope
{
    /**
     * Cache column existence per table within the request to avoid repeated schema queries.
     *
     * @var array<string, bool>
     */
    private static array $hasColumnCache = [];

    public static function resetCache(): void
    {
        self::$hasColumnCache = [];
    }

    public function apply(Builder $builder, Model $model): void
    {
        $table = $model->getTable();
        if (! $this->tableHasCompanyId($table)) {
            return;
        }

        $companyId = CompanyContext::currentId();
        if ($companyId !== null) {
            $builder->where("{$table}.company_id", $companyId);
        }
    }

    private function tableHasCompanyId(string $table): bool
    {
        if (! array_key_exists($table, self::$hasColumnCache)) {
            self::$hasColumnCache[$table] = Schema::hasColumn($table, 'company_id');
        }

        return self::$hasColumnCache[$table];
    }
}
