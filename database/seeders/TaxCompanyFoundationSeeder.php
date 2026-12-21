<?php

namespace Database\Seeders;

use App\Models\Finance\Company;
use App\Models\Finance\OrganizationType;
use App\Models\Finance\TaxConfiguration;
use App\Models\Finance\TaxFinancialYear;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class TaxCompanyFoundationSeeder extends Seeder
{
    public function run(): void
    {
        $orgTypes = [
            [
                'name' => 'Private Limited Company',
                'slug' => 'private_limited',
                'description' => 'Company incorporated under the Companies Act No. 07 of 2007 as a private limited entity.',
                'is_system' => true,
            ],
            [
                'name' => 'Public Limited Company',
                'slug' => 'public_limited',
                'description' => 'Public limited or listed company incorporated under the Companies Act.',
                'is_system' => true,
            ],
            [
                'name' => 'Government-Owned Company',
                'slug' => 'government_owned_company',
                'description' => 'State-owned enterprise or government-owned company; tax treatment follows approved rules only.',
                'is_system' => true,
            ],
            [
                'name' => 'Government Department/Ministry',
                'slug' => 'government_department_ministry',
                'description' => 'Government department or ministry; exemptions require explicit legal reference.',
                'is_system' => true,
            ],
            [
                'name' => 'Statutory Corporation',
                'slug' => 'statutory_corporation',
                'description' => 'Statutory board or corporation established by an Act of Parliament.',
                'is_system' => true,
            ],
        ];

        foreach ($orgTypes as $type) {
            OrganizationType::updateOrCreate(
                ['slug' => $type['slug']],
                [
                    'name' => $type['name'],
                    'description' => $type['description'],
                    'is_system' => $type['is_system'],
                    'is_active' => true,
                ]
            );
        }

        $privateLtd = OrganizationType::where('slug', 'private_limited')->firstOrFail();

        $inscript = Company::updateOrCreate(
            ['legal_name' => 'INSCRIPT (PVT) LTD'],
            [
                'organization_type_id' => $privateLtd->id,
                'country' => 'Sri Lanka',
                'tax_jurisdiction' => 'Sri Lanka (IRD)',
                'main_business_activity' => 'Web Development, Software Development, Web Applications, Hosting, Subscriptions & Maintenance',
                'financial_year_start_month' => 4,
                'applies_local_income' => true,
                'applies_foreign_income' => true,
                'applies_service_export' => true,
                'registration_status' => 'registered',
                'exemption_status' => 'none',
                'exemption_legal_reference' => null,
                'is_active' => true,
                'is_default' => true,
            ]
        );

        // Assign all existing Super Admins to INSCRIPT
        $superAdmins = User::where('role', 'super_admin')
            ->orWhere('is_super_admin', true)
            ->get();

        foreach ($superAdmins as $admin) {
            $inscript->users()->syncWithoutDetaching([
                $admin->id => ['role' => 'admin'],
            ]);
        }

        // Ensure INSCRIPT has an initial FY 2025/26 configuration & financial year derived from existing verified records (if not already present)
        if (Schema::hasTable('tax_configurations') && Schema::hasColumn('tax_configurations', 'company_id')) {
            $existing2025Config = TaxConfiguration::withoutCompanyScope()
                ->where('company_id', $inscript->id)
                ->where('tax_year', '2025/26')
                ->first();

            if (! $existing2025Config) {
                TaxConfiguration::create([
                    'company_id' => $inscript->id,
                    'tax_year' => '2025/26',
                    'standard_rate_percent' => 30.00,
                    'threshold_amount' => 0.00,
                    'effective_from' => '2025-04-01',
                    'is_active' => true,
                    'notes' => 'Initial Y/A 2025/26 configuration seeded for INSCRIPT (PVT) LTD (1 April 2025 – 31 March 2026).',
                ]);
            }
        }

        if (Schema::hasTable('tax_financial_years') && Schema::hasColumn('tax_financial_years', 'company_id')) {
            TaxFinancialYear::withoutCompanyScope()->firstOrCreate(
                [
                    'company_id' => $inscript->id,
                    'year_label' => '2025/26',
                ],
                [
                    'start_date' => '2025-04-01',
                    'end_date' => '2026-03-31',
                    'status' => 'open',
                    'opening_loss_balance' => 0,
                    'opening_credit_balance' => 0,
                    'rule_version' => 'v2025.1',
                    'legislation_verified' => false,
                ]
            );
        }
    }
}
