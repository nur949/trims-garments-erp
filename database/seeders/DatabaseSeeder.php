<?php

namespace Database\Seeders;

use App\Actions\SetUpCompany;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Activity;
use App\Support\CompanyContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Demo data: Meghna Trims & Accessories (three branches) and a smaller
 * sister company, Meghna Packaging. Names, addresses, BIN and phone numbers
 * are placeholders for the client's real details.
 */
class DatabaseSeeder extends Seeder
{
    /** Role presets. Modules that do not exist yet are dropped by Role::cleanPermissions. */
    public const ROLES = [
        'Admin' => ['Runs the system for the company: setup, users and every module.', '*'],
        'Manager' => ['Sees every module, approves purchases, sales and expenses.', ['dashboard', 'branches:view', 'warehouses:view', 'masters:view', 'financial_years:view', 'activity:view']],
        'Accountant' => ['Vouchers, ledgers, bank, VAT and financial reports.', ['dashboard', 'masters', 'financial_years', 'number_series:view']],
        'Sales Executive' => ['Quotations, orders, invoices and customer collections.', ['dashboard']],
        'Purchase Manager' => ['Requisitions, supplier quotations, POs and supplier payments.', ['dashboard']],
        'Store Manager' => ['Receives goods, issues stock, runs counts and adjustments.', ['dashboard', 'warehouses:view']],
        'Warehouse Manager' => ['Runs one or more warehouses: transfers, racks, damage and counts.', ['dashboard', 'warehouses:view,edit']],
        'Employee' => ['Own profile only, plus whatever is added for the job.', []],
    ];

    public function run(): void
    {
        Activity::$enabled = false;

        $this->currencies();
        $this->settings();
        $roles = $this->roles();

        $trims = $this->company([
            'name' => 'Meghna Trims & Accessories', 'code' => 'MTA',
            'legal_name' => 'Meghna Trims & Accessories Ltd.',
            'phone' => '+880 2 4895 2210', 'email' => 'info@meghnatrims.com', 'website' => 'https://meghnatrims.com',
            'address' => 'House 14, Road 7, Sector 3, Uttara, Dhaka 1230',
            'bin_number' => '000456789-0102', 'tin_number' => '432198765012', 'trade_license' => 'DNCC-0412-2019',
        ], [
            ['ASH', 'Ashulia', 'Jamgora, Ashulia, Savar, Dhaka 1341', '+880 1711 204 330', 'ASH1', 'Ashulia godown'],
            ['CTG', 'Chattogram', 'Plot 22, CEPZ Road, Halishahar, Chattogram 4223', '+880 1819 330 512', 'CTG1', 'CEPZ godown'],
        ]);

        $packaging = $this->company([
            'name' => 'Meghna Packaging', 'code' => 'MPK',
            'legal_name' => 'Meghna Packaging Solutions Ltd.',
            'phone' => '+880 2 4895 2211', 'email' => 'sales@meghnapack.com',
            'address' => 'Tongi BSCIC, Gazipur 1710',
            'bin_number' => '000456790-0103',
        ], []);

        $this->people($roles, $trims, $packaging);
        $this->call(TradeDemoSeeder::class);

        Activity::$enabled = true;
        Cache::forget('site_settings');
    }

    protected function currencies(): void
    {
        foreach ([
            ['BDT', 'Bangladeshi Taka', 'Tk', 2],
            ['USD', 'US Dollar', '$', 2],
            ['EUR', 'Euro', 'EUR', 2],
            ['GBP', 'Pound Sterling', 'GBP', 2],
            ['CNY', 'Chinese Yuan', 'CNY', 2],
            ['INR', 'Indian Rupee', 'INR', 2],
            ['HKD', 'Hong Kong Dollar', 'HKD', 2],
        ] as [$code, $name, $symbol, $decimals]) {
            Currency::updateOrCreate(['code' => $code], ['name' => $name, 'symbol' => $symbol, 'decimals' => $decimals, 'is_active' => true]);
        }
    }

    protected function settings(): void
    {
        foreach ([
            'site_name' => 'Trims ERP',
            'date_format' => 'd M Y',
            'number_style' => 'international',
            'login_max_attempts' => '5',
            'support_contact' => 'Forgot your password? Ask your administrator to reset it.',
            'session_note' => 'Authorised staff only. Every change is recorded.',
        ] as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    /** @return array<string, Role> */
    protected function roles(): array
    {
        $all = collect(Role::modules())->map(fn ($m) => $m['actions'])->all();
        $roles = [];

        foreach (self::ROLES as $name => [$description, $grants]) {
            if ($grants === '*') {
                $permissions = $all;
            } else {
                $permissions = [];
                foreach ($grants as $grant) {
                    [$module, $actions] = array_pad(explode(':', $grant, 2), 2, null);
                    $permissions[$module] = $actions ? explode(',', 'view,'.$actions) : ($all[$module] ?? ['view']);
                }
            }

            $roles[$name] = Role::updateOrCreate(['name' => $name], [
                'description' => $description,
                'permissions' => Role::cleanPermissions($permissions),
            ]);
        }

        return $roles;
    }

    /** @param list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string}> $branches */
    protected function company(array $details, array $branches): Company
    {
        $company = Company::updateOrCreate(['code' => $details['code']], $details + ['base_currency' => 'BDT', 'is_active' => true]);
        app(SetUpCompany::class)($company);

        CompanyContext::runAs($company->id, function () use ($company, $branches) {
            Branch::where('code', 'HO')->update(['name' => 'Head office, Uttara', 'address' => $company->address]);
            Warehouse::where('code', 'WH1')->update(['name' => 'Uttara store room']);

            // No branches in the panel: every warehouse sits under the head office.
            foreach ($branches as [, , $address, $phone, $whCode, $whName]) {
                Warehouse::updateOrCreate(['code' => $whCode], ['name' => $whName, 'address' => $address, 'phone' => $phone]);
            }

            ExchangeRate::updateOrCreate(['currency_code' => 'USD', 'effective_on' => today()->startOfMonth()], ['rate' => 122.50, 'note' => 'Bangladesh Bank, month opening']);
            ExchangeRate::updateOrCreate(['currency_code' => 'EUR', 'effective_on' => today()->startOfMonth()], ['rate' => 132.80, 'note' => 'Bangladesh Bank, month opening']);
        });

        return $company;
    }

    protected function people(array $roles, Company $trims, Company $packaging): void
    {
        $password = config('app.seed_admin_password') ?: Str::password(16);

        $admin = User::firstOrNew(['email' => 'admin@meghnatrims.com']);
        $admin->fill(['name' => 'System Admin', 'password' => $password, 'phone' => '01711000001'])
            ->forceFill(['is_admin' => true, 'is_active' => true])->save();

        $ashuliaGodown = CompanyContext::runAs($trims->id, fn () => Warehouse::where('code', 'ASH1')->first());

        $staff = [
            ['Farhana Akter', 'farhana@meghnatrims.com', 'Admin', null, [$trims, $packaging]],
            ['Rafiqul Islam', 'rafiq@meghnatrims.com', 'Manager', null, [$trims]],
            ['Shamima Nasrin', 'accounts@meghnatrims.com', 'Accountant', null, [$trims, $packaging]],
            ['Tanvir Hasan', 'tanvir@meghnatrims.com', 'Sales Executive', null, [$trims]],
            ['Mizanur Rahman', 'purchase@meghnatrims.com', 'Purchase Manager', null, [$trims]],
            ['Kamal Hossain', 'store@meghnatrims.com', 'Store Manager', null, [$trims]],
            ['Abdul Karim', 'ashulia.godown@meghnatrims.com', 'Warehouse Manager', null, [$trims]],
        ];

        foreach ($staff as [$name, $email, $role, $branch, $companies]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->fill(['name' => $name, 'password' => $password, 'role_id' => $roles[$role]->id, 'branch_id' => $branch?->id])
                ->forceFill(['is_active' => true])->save();
            $user->companies()->sync(collect($companies)->pluck('id'));
        }

        if ($ashuliaGodown) {
            User::where('email', 'ashulia.godown@meghnatrims.com')->first()->warehouses()->sync([$ashuliaGodown->id]);
            $ashuliaGodown->update(['manager_id' => User::where('email', 'ashulia.godown@meghnatrims.com')->value('id')]);
        }

        if (! config('app.seed_admin_password')) {
            $this->command?->warn('SEED_ADMIN_PASSWORD is empty. Every seeded account got this password: '.$password);
        }
        $this->command?->info('Super admin: admin@meghnatrims.com. Change seeded passwords after the first sign in.');
    }
}
