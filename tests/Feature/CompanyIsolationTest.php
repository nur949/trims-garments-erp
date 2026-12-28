<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Unit;
use App\Models\Warehouse;
use Tests\TestCase;

class CompanyIsolationTest extends TestCase
{
    public function test_lists_show_only_the_current_company(): void
    {
        $mine = $this->company('AAA');
        $other = $this->company('BBB');
        $this->inCompany($mine, fn () => Warehouse::create(['name' => 'Ashulia godown', 'code' => 'ASH1']));
        $this->inCompany($other, fn () => Warehouse::create(['name' => 'Narayanganj godown', 'code' => 'NGJ1']));

        $this->actingAs($this->staff(['warehouses' => ['view']], $mine))
            ->get(route('admin.resource.index', 'warehouses'))
            ->assertOk()
            ->assertSee('Ashulia godown')
            ->assertDontSee('Narayanganj godown');
    }

    public function test_records_of_another_company_are_not_found(): void
    {
        $mine = $this->company('AAA');
        $other = $this->company('BBB');
        $theirs = $this->inCompany($other, fn () => Warehouse::create(['name' => 'Narayanganj godown', 'code' => 'NGJ1']));
        $user = $this->staff(['warehouses' => ['view', 'edit', 'delete']], $mine);

        $this->actingAs($user)->get(route('admin.resource.edit', ['warehouses', $theirs->id]))->assertNotFound();
        $this->actingAs($user)->put(route('admin.resource.update', ['warehouses', $theirs->id]), ['name' => 'Taken', 'code' => 'NGJ1'])->assertNotFound();
        $this->actingAs($user)->delete(route('admin.resource.destroy', ['warehouses', $theirs->id]))->assertNotFound();

        $this->assertSame('Narayanganj godown', $theirs->fresh()->name);
    }

    public function test_new_records_are_stamped_with_the_company_and_codes_are_unique_per_company(): void
    {
        $mine = $this->company('AAA');
        $other = $this->company('BBB');
        $this->inCompany($other, fn () => Warehouse::create(['name' => 'Ashulia godown', 'code' => 'ASH1']));
        $user = $this->staff(['warehouses' => ['view', 'create']], $mine);

        $this->actingAs($user)->post(route('admin.resource.store', 'warehouses'), ['name' => 'Ashulia godown', 'code' => 'ash1'])
            ->assertRedirect();

        $warehouse = $this->inCompany($mine, fn () => Warehouse::where('code', 'ASH1')->first());
        $this->assertNotNull($warehouse);
        $this->assertSame($mine->id, $warehouse->company_id);
        $this->assertSame($this->inCompany($mine, fn () => Branch::value('id')), $warehouse->branch_id);

        $this->actingAs($user)->post(route('admin.resource.store', 'warehouses'), ['name' => 'Again', 'code' => 'ASH1'])
            ->assertSessionHasErrors('code');
    }

    public function test_a_form_cannot_point_at_another_companys_record(): void
    {
        $mine = $this->company('AAA');
        $other = $this->company('BBB');
        $theirPieces = $this->inCompany($other, fn () => Unit::where('name', 'Pieces')->first());

        $this->actingAs($this->staff(['masters' => ['view', 'create']], $mine))
            ->post(route('admin.resource.store', 'units'), ['name' => 'Half dozen', 'short_name' => 'hdz', 'base_unit_id' => $theirPieces->id, 'factor' => 6])
            ->assertSessionHasErrors('base_unit_id');

        $this->assertFalse(Unit::withoutGlobalScopes()->where('name', 'Half dozen')->exists());
    }

    public function test_switching_company_is_limited_to_the_persons_companies(): void
    {
        $mine = $this->company('AAA');
        $second = $this->company('BBB');
        $foreign = $this->company('CCC');
        $user = $this->staff(['dashboard' => ['view'], 'warehouses' => ['view']], [$mine, $second]);
        $this->inCompany($second, fn () => Warehouse::create(['name' => 'Tongi store', 'code' => 'TNG1']));

        $this->actingAs($user)->post(route('admin.company.switch'), ['company' => $foreign->id])->assertSessionHasErrors('company');

        $this->actingAs($user)->post(route('admin.company.switch'), ['company' => $second->id])->assertRedirect();
        $this->actingAs($user)->get(route('admin.resource.index', 'warehouses'))->assertSee('Tongi store');
    }

    public function test_an_account_without_a_company_cannot_use_the_panel(): void
    {
        $user = $this->staff(['dashboard' => ['view']], []);

        $this->actingAs($user)->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }
}
