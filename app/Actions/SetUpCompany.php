<?php

namespace App\Actions;

use App\Enums\DocumentType;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\NumberSeries;
use App\Models\TaxRate;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\CompanyContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A new company starts ready to trade: head office branch, main warehouse,
 * the usual trims units, Bangladesh VAT rates, the current July to June
 * financial year and one number series per document. Safe to run again.
 */
class SetUpCompany
{
    public const UNITS = [
        ['Pieces', 'pcs', null, 1, false],
        ['Dozen', 'dz', 'Pieces', 12, false],
        ['Gross', 'gr', 'Pieces', 144, false],
        ['Box', 'box', null, 1, false],
        ['Roll', 'roll', null, 1, false],
        ['Kilogram', 'kg', null, 1, true],
        ['Meter', 'm', null, 1, true],
        ['Yard', 'yd', null, 1, true],
        ['Cone', 'cone', null, 1, false],
    ];

    public function __invoke(Company $company, ?User $by = null): void
    {
        CompanyContext::runAs($company->id, fn () => DB::transaction(function () use ($company, $by) {
            if ($by && ! $by->is_admin) {
                $company->users()->syncWithoutDetaching([$by->id]);
            }

            $branch = Branch::firstOrCreate(['code' => 'HO'], ['name' => 'Head office', 'address' => $company->address, 'phone' => $company->phone]);
            Warehouse::firstOrCreate(['code' => 'WH1'], ['branch_id' => $branch->id, 'name' => 'Main warehouse', 'address' => $company->address]);

            foreach (self::UNITS as [$name, $short, $base, $factor, $decimal]) {
                Unit::firstOrCreate(['name' => $name], [
                    'short_name' => $short,
                    'base_unit_id' => $base ? Unit::where('name', $base)->value('id') : null,
                    'factor' => $factor,
                    'allows_decimal' => $decimal,
                ]);
            }

            foreach ([['VAT 15%', 'vat', 15], ['VAT 7.5%', 'vat', 7.5], ['VAT 5%', 'vat', 5], ['VAT exempt', 'vat', 0]] as [$name, $type, $rate]) {
                TaxRate::firstOrCreate(['name' => $name], ['type' => $type, 'rate' => $rate]);
            }

            $start = Carbon::create(today()->month >= 7 ? today()->year : today()->year - 1, 7, 1);
            FinancialYear::firstOrCreate(['name' => 'FY '.$start->format('Y').'-'.$start->copy()->addYear()->format('y')], [
                'starts_on' => $start,
                'ends_on' => $start->copy()->addYear()->subDay(),
                'is_current' => ! FinancialYear::where('is_current', true)->exists(),
            ]);

            foreach (DocumentType::cases() as $type) {
                NumberSeries::firstOrCreate(['document_type' => $type->value], ['prefix' => $type->defaultPrefix()]);
            }

            $this->chartOfAccounts();
        }));
    }

    /**
     * Bangladesh trading chart. Rows: code, name, type, kind, parent code, is group.
     * Accounts with a kind are the ones automatic postings use; they cannot be deleted.
     */
    public const CHART = [
        ['1000', 'Assets', 'asset', null, null, true],
        ['1100', 'Current assets', 'asset', null, '1000', true],
        ['1110', 'Cash in hand', 'asset', 'cash', '1100', false],
        ['1120', 'Bank accounts', 'asset', null, '1100', true],
        ['1121', 'Main bank account', 'asset', 'bank', '1120', false],
        ['1130', 'Mobile banking', 'asset', null, '1100', true],
        ['1131', 'bKash merchant', 'asset', 'mobile', '1130', false],
        ['1140', 'Accounts receivable', 'asset', 'receivable', '1100', false],
        ['1150', 'Inventory', 'asset', 'inventory', '1100', false],
        ['1160', 'VAT input (rebate)', 'asset', 'vat_input', '1100', false],
        ['1170', 'Employee advances', 'asset', 'employee_advance', '1100', false],
        ['1200', 'Fixed assets', 'asset', null, '1000', true],
        ['1210', 'Office equipment', 'asset', null, '1200', false],
        ['1220', 'Furniture and fixtures', 'asset', null, '1200', false],
        ['2000', 'Liabilities', 'liability', null, null, true],
        ['2110', 'Accounts payable', 'liability', 'payable', '2000', false],
        ['2120', 'VAT payable', 'liability', 'vat_output', '2000', false],
        ['2130', 'Salary and commission payable', 'liability', 'salary_payable', '2000', false],
        ['2140', 'Goods received, not invoiced', 'liability', 'grni', '2000', false],
        ['3000', 'Equity', 'equity', null, null, true],
        ['3100', "Owner's capital", 'equity', 'capital', '3000', false],
        ['3200', 'Retained earnings', 'equity', 'retained', '3000', false],
        ['3300', 'Opening balance equity', 'equity', 'opening_equity', '3000', false],
        ['4000', 'Income', 'income', null, null, true],
        ['4100', 'Sales', 'income', 'sales', '4000', false],
        ['4110', 'Sales returns', 'income', 'sales_return', '4000', false],
        ['4120', 'Sales discount', 'income', 'sales_discount', '4000', false],
        ['4200', 'Other income', 'income', 'other_income', '4000', false],
        ['4300', 'Exchange gain or loss', 'income', 'exchange_gain', '4000', false],
        ['5000', 'Cost of sales', 'expense', null, null, true],
        ['5100', 'Cost of goods sold', 'expense', 'cogs', '5000', false],
        ['5200', 'Stock loss and damage', 'expense', 'stock_loss', '5000', false],
        ['6000', 'Operating expenses', 'expense', null, null, true],
        ['6100', 'Office rent', 'expense', null, '6000', false],
        ['6110', 'Salaries', 'expense', 'salary', '6000', false],
        ['6120', 'Transport cost', 'expense', 'freight', '6000', false],
        ['6130', 'Loading and unloading', 'expense', null, '6000', false],
        ['6140', 'Warehouse expenses', 'expense', null, '6000', false],
        ['6150', 'Utility bills', 'expense', null, '6000', false],
        ['6160', 'Marketing', 'expense', null, '6000', false],
        ['6170', 'Maintenance', 'expense', null, '6000', false],
        ['6180', 'Sales commission', 'expense', 'commission', '6000', false],
        ['6190', 'Customs and clearing', 'expense', 'customs', '6000', false],
        ['6900', 'Other expenses', 'expense', 'expense', '6000', false],
    ];

    protected function chartOfAccounts(): void
    {
        foreach (self::CHART as [$code, $name, $type, $kind, $parent, $group]) {
            $account = Account::firstOrNew(['code' => $code]);
            if ($account->exists) {
                continue;
            }
            $account->fill([
                'name' => $name, 'type' => $type, 'kind' => $kind, 'is_group' => $group,
                'parent_id' => $parent ? Account::where('code', $parent)->value('id') : null,
            ]);
            $account->is_system = $kind !== null || $group;
            $account->save();
        }
    }
}
