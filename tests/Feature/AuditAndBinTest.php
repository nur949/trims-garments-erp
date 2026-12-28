<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Warehouse;
use Tests\TestCase;

class AuditAndBinTest extends TestCase
{
    public function test_changes_are_logged_with_old_and_new_values(): void
    {
        $company = $this->company();
        $warehouse = $this->inCompany($company, fn () => Warehouse::create(['name' => 'Ashulia', 'code' => 'ASH1']));
        $user = $this->staff(['warehouses' => ['view', 'edit']], $company);

        $this->actingAs($user)->put(route('admin.resource.update', ['warehouses', $warehouse->id]), [
            'name' => 'Ashulia, Jamgora', 'code' => 'ASH1', 'is_active' => 1,
        ])->assertRedirect();

        $log = ActivityLog::where('event', 'updated')->where('subject_id', $warehouse->id)->latest('id')->first();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($company->id, $log->company_id);
        $this->assertSame(['Ashulia', 'Ashulia, Jamgora'], $log->changes['name']);
    }

    public function test_passwords_are_never_written_to_the_log(): void
    {
        $user = $this->staff(['dashboard' => ['view']]);
        $user->update(['password' => 'Another#Pass456']);

        $log = ActivityLog::where('subject_type', $user->getMorphClass())->where('subject_id', $user->id)->where('event', 'updated')->latest('id')->first();
        $this->assertSame(['hidden', 'changed'], $log->changes['password']);
        $this->assertStringNotContainsString('Another#Pass456', json_encode($log->changes));
    }

    public function test_deleted_records_go_to_the_bin_and_come_back(): void
    {
        $company = $this->company();
        $warehouse = $this->inCompany($company, fn () => Warehouse::create(['name' => 'Ashulia', 'code' => 'ASH1']));
        $user = $this->staff(['warehouses' => ['view', 'delete']], $company);

        $this->actingAs($user)->delete(route('admin.resource.destroy', ['warehouses', $warehouse->id]))->assertRedirect();
        $this->assertSoftDeleted($warehouse);
        $this->actingAs($user)->get(route('admin.resource.index', ['warehouses', 'trashed' => 1]))->assertSee('Ashulia')->assertSee('Restore');

        $this->actingAs($user)->post(route('admin.resource.restore', ['warehouses', $warehouse->id]))->assertRedirect();
        $this->assertNotSoftDeleted($warehouse);
        $this->assertTrue(ActivityLog::where('event', 'restored')->where('subject_id', $warehouse->id)->exists());
    }

    public function test_activity_log_shows_only_the_current_company(): void
    {
        $mine = $this->company('AAA');
        $other = $this->company('BBB');
        $this->inCompany($mine, fn () => Warehouse::create(['name' => 'Ashulia', 'code' => 'ASH1']));
        $this->inCompany($other, fn () => Warehouse::create(['name' => 'Narayanganj', 'code' => 'NGJ1']));

        $this->actingAs($this->staff(['activity' => ['view']], $mine))
            ->get(route('admin.activity.index'))
            ->assertOk()
            ->assertSee('Warehouse Ashulia added')
            ->assertDontSee('Narayanganj');
    }
}
