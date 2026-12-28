<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Warehouse;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    public function test_each_action_needs_its_own_permission(): void
    {
        $company = $this->company();
        $warehouse = $this->inCompany($company, fn () => Warehouse::create(['name' => 'Ashulia', 'code' => 'ASH1']));
        $viewer = $this->staff(['warehouses' => ['view']], $company);

        $this->actingAs($viewer)->get(route('admin.resource.index', 'warehouses'))->assertOk()->assertDontSee('Add warehouse');
        $this->actingAs($viewer)->get(route('admin.resource.create', 'warehouses'))->assertForbidden();
        $this->actingAs($viewer)->post(route('admin.resource.store', 'warehouses'), ['name' => 'X', 'code' => 'X'])->assertForbidden();
        $this->actingAs($viewer)->put(route('admin.resource.update', ['warehouses', $warehouse->id]), ['name' => 'Y', 'code' => 'ASH1'])->assertForbidden();
        $this->actingAs($viewer)->post(route('admin.resource.toggle', ['warehouses', $warehouse->id]), ['field' => 'is_active'])->assertForbidden();
        $this->actingAs($viewer)->delete(route('admin.resource.destroy', ['warehouses', $warehouse->id]))->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.resource.index', ['warehouses', 'export' => 1]))->assertForbidden();
    }

    public function test_sections_outside_the_role_are_closed_and_hidden(): void
    {
        $user = $this->staff(['dashboard' => ['view'], 'warehouses' => ['view']]);

        $this->actingAs($user)->get(route('admin.resource.index', 'units'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Warehouses')
            ->assertDontSee('Roles and permissions')
            ->assertDontSee(route('admin.resource.index', 'units'));
    }

    public function test_a_person_without_dashboard_lands_on_their_first_section(): void
    {
        $user = $this->staff(['warehouses' => ['view']]);

        $this->actingAs($user)->get(route('admin.dashboard'))->assertRedirect(route('admin.resource.index', 'warehouses'));
    }

    public function test_role_permissions_drop_unknown_modules_and_sections_without_view(): void
    {
        $clean = Role::cleanPermissions([
            'masters' => ['create', 'edit'],
            'warehouses' => ['view', 'approve', 'delete'],
            'made_up' => ['view'],
        ]);

        $this->assertSame(['warehouses' => ['view', 'delete']], $clean);
    }

    public function test_role_form_saves_the_matrix(): void
    {
        $this->company();
        $admin = $this->superAdmin();

        $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'Store keeper',
            'permissions' => ['warehouses' => ['view', 'edit'], 'masters' => ['create']],
        ])->assertRedirect();

        $this->assertSame(['warehouses' => ['view', 'edit']], Role::where('name', 'Store keeper')->first()->permissions);
    }
}
