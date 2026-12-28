<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['company_id', 'number', 'direction', 'lc_id', 'document_id', 'customer_id', 'supplier_id', 'mode', 'shipping_line_id', 'forwarder_id', 'port_of_loading_id', 'port_of_discharge_id', 'booking_number', 'bl_number', 'awb_number', 'coo_number', 'vessel', 'etd', 'eta', 'shipped_on', 'arrived_on', 'status', 'freight_cost', 'clearing_cost', 'customs_cost', 'notes'])]
class Shipment extends Model
{
    use BelongsToCompany, RecordsActivity, SoftDeletes;

    protected function casts(): array
    {
        return ['etd' => 'date', 'eta' => 'date', 'shipped_on' => 'date', 'arrived_on' => 'date', 'freight_cost' => 'decimal:2', 'clearing_cost' => 'decimal:2', 'customs_cost' => 'decimal:2'];
    }

    public function lc(): BelongsTo
    {
        return $this->belongsTo(Lc::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function shippingLine(): BelongsTo
    {
        return $this->belongsTo(ShippingLine::class);
    }

    public function forwarder(): BelongsTo
    {
        return $this->belongsTo(Forwarder::class);
    }

    public function portOfLoading(): BelongsTo
    {
        return $this->belongsTo(Port::class, 'port_of_loading_id');
    }

    public function portOfDischarge(): BelongsTo
    {
        return $this->belongsTo(Port::class, 'port_of_discharge_id');
    }

    public function containers(): HasMany
    {
        return $this->hasMany(Container::class);
    }

    public const STATUSES = ['planned' => 'Planned', 'booked' => 'Booked', 'shipped' => 'Shipped', 'arrived' => 'Arrived', 'delivered' => 'Delivered'];

    public function activityName(): string
    {
        return $this->number;
    }
}
