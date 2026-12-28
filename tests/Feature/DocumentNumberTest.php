<?php

namespace Tests\Feature;

use App\Enums\DocumentType;
use App\Models\NumberSeries;
use App\Support\DocumentNumber;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DocumentNumberTest extends TestCase
{
    public function test_numbers_follow_on_per_company(): void
    {
        $first = $this->company('AAA');
        $second = $this->company('BBB');

        $a1 = $this->inCompany($first, fn () => DocumentNumber::next(DocumentType::SalesInvoice, Carbon::parse('2026-11-01')));
        $a2 = $this->inCompany($first, fn () => DocumentNumber::next(DocumentType::SalesInvoice, Carbon::parse('2026-11-02')));
        $b1 = $this->inCompany($second, fn () => DocumentNumber::next(DocumentType::SalesInvoice, Carbon::parse('2026-11-02')));

        $this->assertSame('INV-26-00001', $a1);
        $this->assertSame('INV-26-00002', $a2);
        $this->assertSame('INV-26-00001', $b1);
    }

    public function test_yearly_series_start_again_in_a_new_year(): void
    {
        $company = $this->company();

        $this->inCompany($company, function () {
            DocumentNumber::next(DocumentType::PurchaseOrder, Carbon::parse('2026-12-30'));
            DocumentNumber::next(DocumentType::PurchaseOrder, Carbon::parse('2026-12-31'));
            $this->assertSame('PO-27-00001', DocumentNumber::next(DocumentType::PurchaseOrder, Carbon::parse('2027-01-02')));
        });
    }

    public function test_series_without_yearly_reset_keep_counting(): void
    {
        $company = $this->company();

        $this->inCompany($company, function () {
            NumberSeries::where('document_type', DocumentType::JournalVoucher->value)->update(['yearly_reset' => false, 'prefix' => 'JRN', 'padding' => 4, 'next_number' => 41]);

            $this->assertSame('JRN-0041', DocumentNumber::next(DocumentType::JournalVoucher, Carbon::parse('2026-12-31')));
            $this->assertSame('JRN-0042', DocumentNumber::next(DocumentType::JournalVoucher, Carbon::parse('2027-01-01')));
        });
    }

    public function test_series_can_be_edited_but_not_added_or_deleted_from_the_panel(): void
    {
        $company = $this->company();
        $series = $this->inCompany($company, fn () => NumberSeries::where('document_type', 'sales_invoice')->first());
        $user = $this->staff(['number_series' => ['view', 'edit']], $company);

        $this->actingAs($user)->get(route('admin.resource.index', 'number-series'))->assertOk()->assertSee('INV-');
        $this->actingAs($user)->put(route('admin.resource.update', ['number-series', $series->id]), [
            'prefix' => 'si', 'next_number' => 100, 'padding' => 6, 'yearly_reset' => 1,
        ])->assertRedirect();
        $this->assertSame('SI', $series->fresh()->prefix);

        $this->actingAs($this->superAdmin())->get(route('admin.resource.create', 'number-series'))->assertNotFound();
    }
}
