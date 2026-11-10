<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'tax_type',
        'title',
        'tax_year',
        'effective_from',
        'effective_to',
        'standard_rate_percent',
        'rules_data',
        'description',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
        'standard_rate_percent' => 'decimal:2',
        'rules_data' => 'array',
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function calculations(): HasMany
    {
        return $this->hasMany(TaxCalculation::class);
    }
}
