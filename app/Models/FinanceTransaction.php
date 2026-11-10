<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceTransaction extends Model
{
    use HasFactory;

    public const INCOME_CATEGORIES = [
        'Client Project Retainers' => 'Client Project Retainers',
        'Web Development Services' => 'Web Development Services',
        'Custom Software Solutions' => 'Custom Software Solutions',
        'Maintenance & Support Contracts' => 'Maintenance & Support Contracts',
        'Consulting & Technical Advisory' => 'Consulting & Technical Advisory',
        'Interest & Investment Return' => 'Interest & Investment Return',
        'Other Operating Income' => 'Other Operating Income',
    ];

    public const EXPENSE_CATEGORIES = [
        'Employee Salaries & Payroll' => 'Employee Salaries & Payroll',
        'Office Rent & Facilities' => 'Office Rent & Facilities',
        'Electricity, Water & Utilities' => 'Electricity, Water & Utilities',
        'High-Speed Internet & Telco' => 'High-Speed Internet & Telco',
        'Cloud Hosting & Infrastructure' => 'Cloud Hosting & Infrastructure',
        'Software Subscriptions & SaaS' => 'Software Subscriptions & SaaS',
        'Equipment & Hardware Purchases' => 'Equipment & Hardware Purchases',
        'Office Supplies & Consumables' => 'Office Supplies & Consumables',
        'Transport & Traveling Expenses' => 'Transport & Traveling Expenses',
        'Legal, Audit & Professional Fees' => 'Legal, Audit & Professional Fees',
        'Marketing, Branding & Advertising' => 'Marketing, Branding & Advertising',
        'Staff Welfare & Refreshments' => 'Staff Welfare & Refreshments',
        'Bank Charges & Card Processing' => 'Bank Charges & Card Processing',
        'Repairs & Maintenance' => 'Repairs & Maintenance',
        'Other Operating Expenses' => 'Other Operating Expenses',
    ];

    protected $fillable = [
        'transaction_number',
        'type',
        'category',
        'account_id',
        'amount',
        'transaction_date',
        'payment_method',
        'reference_number',
        'payee_payer',
        'description',
        'receipt_attachment',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_date' => 'date',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isIncome(): bool
    {
        return $this->type === 'income';
    }

    public function isExpense(): bool
    {
        return $this->type === 'expense';
    }
}
