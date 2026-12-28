<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    protected function payload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Kamal Hossain',
            'email' => 'kamal@example.com',
            'role_id' => Role::firstOrCreate(['name' => 'Store'], ['permissions' => ['dashboard' => ['view']]])->id,
            'password' => 'Strong#Pass123',
            'password_confirmation' => 'Strong#Pass123',
            'is_active' => 1,
        ];
    }

    public function test_a_manager_adds_a_person_to_their_company(): void
    {
        $company = $this->company();
        $manager = $this->staff(['users' => ['view', 'create']], $company);

        $this->actingAs($manager)->post(route('admin.users.store'), $this->payload(['companies' => [$company->id]]))
            ->assertRedirect(route('admin.users.index'));

        $kamal = User::where('email', 'kamal@example.com')->first();
        $this->assertTrue($kamal->is_active);
        $this->assertFalse($kamal->is_admin);
        $this->assertSame([$company->id], $kamal->companies()->pluck('companies.id')->all());
    }

    public function test_only_super_admins_can_make_super_admins(): void
    {
        $company = $this->company();
        $manager = $this->staff(['users' => ['view', 'create']], $company);

        $this->actingAs($manager)->post(route('admin.users.store'), $this->payload(['companies' => [$company->id], 'is_admin' => 1]));

        $this->assertFalse(User::where('email', 'kamal@example.com')->first()->is_admin);
    }

    public function test_people_cannot_be_given_companies_the_editor_does_not_work_in(): void
    {
        $company = $this->company('AAA');
        $foreign = $this->company('BBB');
        $manager = $this->staff(['users' => ['view', 'create']], $company);

        $this->actingAs($manager)->post(route('admin.users.store'), $this->payload(['companies' => [$foreign->id]]))
            ->assertSessionHasErrors('companies.0');
    }

    public function test_a_manager_cannot_edit_a_super_admin_or_people_of_other_companies(): void
    {
        $company = $this->company('AAA');
        $foreign = $this->company('BBB');
        $manager = $this->staff(['users' => ['view', 'edit']], $company);
        $outsider = $this->staff(['dashboard' => ['view']], $foreign);

        $this->actingAs($manager)->get(route('admin.users.edit', $this->superAdmin()))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.users.edit', $outsider))->assertNotFound();
    }

    public function test_nobody_switches_off_their_own_account(): void
    {
        $company = $this->company();
        $manager = $this->staff(['users' => ['view', 'edit']], $company);

        $this->actingAs($manager)->put(route('admin.users.update', $manager), [
            'name' => $manager->name, 'email' => $manager->email, 'role_id' => $manager->role_id,
            'companies' => [$company->id], 'is_active' => 0,
        ])->assertRedirect();

        $this->assertTrue($manager->fresh()->is_active);
    }
}
