<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceSeries extends Model
{
    use BelongsToCompany;

    protected $table = 'invoice_series';

    protected $fillable = [
        'company_id',
        'name',
        'prefix',
        'next_number',
        'padding',
        'reset_annually',
        'is_default',
        'is_active',
    ];

    protected $casts = [
        'next_number' => 'integer',
        'padding' => 'integer',
        'reset_annually' => 'boolean',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'series_id');
    }

    public function formatNumber(int $sequence): string
    {
        $padded = str_pad((string) $sequence, max(1, $this->padding), '0', STR_PAD_LEFT);

        return $this->prefix.$padded;
    }
}
