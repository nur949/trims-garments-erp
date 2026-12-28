<?php

namespace Tests;

use App\Actions\SetUpCompany;
use App\Models\Company;
use App\Models\Currency;
use App\Models\Role;
use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CompanyContext::set(null);
        Currency::firstOrCreate(['code' => 'BDT'], ['name' => 'Bangladeshi Taka', 'symbol' => 'Tk']);
        Currency::firstOrCreate(['code' => 'USD'], ['name' => 'US Dollar', 'symbol' => '$']);
    }

    protected function tearDown(): void
    {
        CompanyContext::set(null);
        parent::tearDown();
    }

    /** A company set up the way the panel does it: head office, main warehouse, units, series. */
    protected function company(string $code = 'MTA'): Company
    {
        $company = Company::firstOrCreate(['code' => $code], ['name' => 'Company '.$code, 'base_currency' => 'BDT']);
        app(SetUpCompany::class)($company);

        return $company;
    }

    /**
     * Person with a role granting exactly these permissions, working in the given companies.
     *
     * @param  array<string, list<string>>  $permissions  for example ['branches' => ['view', 'create']]
     */
    protected function staff(array $permissions, Company|array|null $companies = null, ?int $branchId = null): User
    {
        $role = Role::create(['name' => 'Role '.Str::random(6), 'permissions' => $permissions]);
        $user = User::factory()->create(['role_id' => $role->id, 'branch_id' => $branchId]);
        $user->forceFill(['is_active' => true])->save();
        $user->companies()->sync(collect(is_array($companies) ? $companies : [$companies ?? $this->company()])->pluck('id'));

        return $user;
    }

    protected function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true, 'is_active' => true])->save();

        return $user;
    }

    /** Read company scoped rows of one company outside a request. */
    protected function inCompany(Company $company, callable $callback): mixed
    {
        return CompanyContext::runAs($company->id, $callback);
    }
}
