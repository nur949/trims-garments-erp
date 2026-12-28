<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ExchangeRate;
use App\Models\FinancialYear;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\CompanyContext;
use Illuminate\Http\Request;

/**
 * Company overview. The trading figures are a template with sample numbers
 * until sales, purchase, stock and accounts are built; setup progress and
 * recent activity are live.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $company = CompanyContext::current();
        $year = FinancialYear::current();

        $setup = [
            ['label' => 'Company details', 'done' => filled($company->legal_name) && filled($company->bin_number), 'hint' => 'Legal name and BIN are printed on invoices.', 'url' => route('admin.resource.edit', ['companies', $company->id]), 'module' => 'companies'],
            ['label' => 'Warehouses', 'done' => Warehouse::count() > 0, 'hint' => 'Stock is kept per warehouse.', 'url' => route('admin.resource.index', 'warehouses'), 'module' => 'warehouses'],
            ['label' => 'Current financial year', 'done' => $year !== null, 'hint' => 'Reports and vouchers use it.', 'url' => route('admin.resource.index', 'financial-years'), 'module' => 'financial_years'],
            ['label' => 'USD exchange rate', 'done' => ExchangeRate::where('currency_code', 'USD')->exists(), 'hint' => 'Needed for export invoices and LCs.', 'url' => route('admin.resource.index', 'exchange-rates'), 'module' => 'masters'],
            ['label' => 'Team accounts', 'done' => User::worksIn($company->id)->where('is_admin', false)->exists(), 'hint' => 'Give each person their own sign in and role.', 'url' => route('admin.users.index'), 'module' => 'users'],
        ];
        $setup = array_values(array_filter($setup, fn ($s) => $request->user()->canDo($s['module'])));

        return view('admin.dashboard', [
            'company' => $company,
            'year' => $year,
            'sample' => $this->sample(),
            'setup' => collect($setup)->every('done') ? [] : $setup,
            'activity' => $request->user()->canDo('activity')
                ? ActivityLog::where('company_id', $company->id)->with('user:id,name')->latest('id')->limit(6)->get()
                : collect(),
        ]);
    }

    /** Sample figures that show the layout of each dashboard block. */
    protected function sample(): array
    {
        return [
            'cards' => [
                ['Sales', '98,40,300', 'This month, 248 invoices', '+8.1%', 'up', 'cart', 'blue', 'documents.index.sales_invoice'],
                ['Purchase', '74,12,100', 'This month, 21 invoices', '+3.4%', 'up', 'bag', 'amber', 'documents.index.purchase_invoice'],
                ['Stock', '1,10,13,550', 'Value at cost, 3 warehouses', '3 low', 'down', 'package', 'teal', 'stock.index'],
                ['Accounts', '30,68,785', 'Cash, bank and mobile', '+2.1%', 'up', 'coins', 'green', 'money.index'],
                ['LC', 'USD 2,25,000', '4 open LCs', '1 expires soon', 'down', 'globe', 'violet', null],
            ],
            'kpis' => [
                ['Total sales', '98,40,300', 'This month', '+8.1% on last month'],
                ['Total purchase', '74,12,100', 'This month', '+3.4% on last month'],
                ['Stock value', '1,10,13,550', 'At average cost', '3 warehouses'],
                ['Revenue and profit', '24,28,200', 'Gross profit', 'Net profit 13,25,750'],
                ['Customer due', '32,84,600', '12 customers', '4,86,750 overdue'],
                ['Supplier due', '21,04,350', '8 suppliers', '7,08,000 due this week'],
                ['Cash and bank', '30,68,785', 'Cash 1,86,420', 'Bank and mobile 28,82,365'],
                ['Pending orders', '17', '9 sales orders', '5 POs, 3 expenses to approve'],
            ],
            'sales' => [
                'daily' => [['25', 312], ['26', 405], ['27', 0], ['28', 466], ['29', 359], ['30', 422], ['31', 560]],
                'monthly' => [['May', 7.9], ['Jun', 8.6], ['Jul', 8.1], ['Aug', 9.9], ['Sep', 10.5], ['Oct', 11.3]],
                'yearly' => [['FY 23-24', 82.4], ['FY 24-25', 101.7], ['FY 25-26', 119.9], ['FY 26-27', 36.7]],
            ],
            'purchase' => [['Purchase orders', '12', '48,10,000'], ['Goods received', '18', '41,90,400'], ['Purchase invoices', '21', '74,12,100'], ['Returns', '2', '26,800']],
            'top' => [['YKK #5 metal zipper, 18 cm', '64,000 pcs', '19,84,000'], ['Woven main label 50 x 20', '3,80,000 pcs', '7,98,000'], ['Coats Epic 120, black', '1,420 cones', '5,82,200'], ['Polyester button 18L', '1,920 gr', '4,60,800'], ['Poly bag 12 x 16, printed', '2,10,000 pcs', '3,15,000']],
            'low' => [['Polyester button 18L, navy', 'Uttara store room', '42 gr', '100 gr'], ['Elastic 25 mm, black', 'Ashulia godown', '180 m', '500 m'], ['Hangtag string, natural', 'CEPZ godown', '2,000', '5,000']],
            'recent' => [['INV-26-00118', 'Sales invoice', 'Beximco Apparels', '4,86,750'], ['RV-26-00087', 'Collection', 'Ha-Meem Group', '2,50,000'], ['PV-26-00064', 'Supplier payment', 'YKK Bangladesh', '4,00,000'], ['GRN-26-00018', 'Goods received', 'YKK Bangladesh', '15,000 pcs'], ['EXP-26-00141', 'Expense', 'Loading, Ashulia', '6,800']],
            'pending' => [['SO-26-00041', 'Sales order', 'DBL Group', 'Partly delivered'], ['PO-26-00064', 'Purchase order', 'Coats Bangladesh', 'Waiting for approval'], ['PR-26-00027', 'Requisition', 'Store, Ashulia', 'Waiting for approval'], ['EXP-26-00141', 'Expense', 'Loading, Ashulia', 'Waiting for approval']],
            'movement' => [['Purchase receive', 412000, 0], ['Sale and challan', 0, 388400], ['Transfer', 18000, 18000], ['Damage and wastage', 0, 1257], ['Returns', 2800, 960]],
        ];
    }
}
