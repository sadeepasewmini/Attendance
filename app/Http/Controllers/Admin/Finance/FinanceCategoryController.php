<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FinanceCategoryController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Unauthorized access. Super Admin role required.');

        $incomeCategories = FinanceCategory::where('type', 'income')
            ->withCount('transactions')
            ->orderBy('name')
            ->get();

        $expenseCategories = FinanceCategory::where('type', 'expense')
            ->withCount('transactions')
            ->orderBy('name')
            ->get();

        return view('admin.finance.categories.index', compact('incomeCategories', 'expenseCategories'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Unauthorized access. Super Admin role required.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:income,expense'],
            'code' => ['nullable', 'string', 'max:50', 'unique:finance_categories,code'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        if (empty($validated['code'])) {
            $prefix = $validated['type'] === 'income' ? 'INC-' : 'EXP-';
            $validated['code'] = $prefix.strtoupper(Str::slug(substr($validated['name'], 0, 10), ''));
            // Ensure unique
            $counter = 1;
            $baseCode = $validated['code'];
            while (FinanceCategory::where('code', $validated['code'])->exists()) {
                $validated['code'] = $baseCode.'-'.$counter++;
            }
        }

        $category = FinanceCategory::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'code' => $validated['code'],
            'is_system' => false,
            'description' => $validated['description'] ?? null,
        ]);

        FinanceAuditLog::log(
            actionType: 'category_created',
            module: 'categories',
            recordId: $category->id,
            recordType: FinanceCategory::class,
            newValue: $category->only(['name', 'type', 'code', 'description']),
            reason: "Category '{$category->name}' ({$category->type}) created by Super Admin."
        );

        return redirect()->route('admin.finance.categories.index')
            ->with('success', "Category '{$category->name}' created successfully.");
    }

    public function update(Request $request, FinanceCategory $category): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Unauthorized access. Super Admin role required.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:50', 'unique:finance_categories,code,'.$category->id],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $oldValues = $category->only(['name', 'code', 'description']);

        $category->update([
            'name' => $validated['name'],
            'code' => ! empty($validated['code']) ? $validated['code'] : $category->code,
            'description' => array_key_exists('description', $validated) ? $validated['description'] : $category->description,
        ]);

        FinanceAuditLog::log(
            actionType: 'category_updated',
            module: 'categories',
            recordId: $category->id,
            recordType: FinanceCategory::class,
            oldValue: $oldValues,
            newValue: $category->only(['name', 'code', 'description']),
            reason: "Category '{$category->name}' updated by Super Admin."
        );

        return redirect()->route('admin.finance.categories.index')
            ->with('success', "Category '{$category->name}' updated successfully.");
    }

    public function destroy(Request $request, FinanceCategory $category): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Unauthorized access. Super Admin role required.');

        $name = $category->name;
        $type = $category->type;
        $txCount = $category->transactions()->count();

        if ($txCount > 0) {
            return back()->with('error', "Cannot delete category '{$name}' because it has {$txCount} associated transaction(s). Reassign transactions first.");
        }

        $oldValues = $category->only(['name', 'type', 'code']);
        $category->delete();

        FinanceAuditLog::log(
            actionType: 'category_deleted',
            module: 'categories',
            recordId: $category->id,
            recordType: FinanceCategory::class,
            oldValue: $oldValues,
            reason: "Category '{$name}' ({$type}) deleted by Super Admin."
        );

        return redirect()->route('admin.finance.categories.index')
            ->with('success', "Category '{$name}' deleted successfully.");
    }
}
