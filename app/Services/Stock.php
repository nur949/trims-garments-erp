<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentLine;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stock ledger. On hand = sum of movements; reserved = open sales order
 * quantity not yet delivered; available = on hand - reserved.
 * Cost is the moving weighted average per product, kept on products.avg_cost.
 */
class Stock
{
    /**
     * @param  array{warehouse_id: int, branch_id: int, product_id: int, variant_id?: ?int, rack_id?: ?int, batch_no?: ?string, expiry_date?: mixed, date: mixed, type: string, qty: float, unit_cost?: float, note?: ?string}  $data
     *                                                                                                                                                                                                                                 qty is positive for stock in, negative for stock out
     */
    public function move(array $data, ?Model $source = null, bool $allowNegative = false): StockMovement
    {
        $qty = round((float) $data['qty'], 3);
        if ($qty == 0.0) {
            throw ValidationException::withMessages(['qty' => 'Quantity cannot be zero.']);
        }

        $product = Product::whereKey($data['product_id'])->lockForUpdate()->firstOrFail();

        if ($qty < 0 && ! $allowNegative) {
            $onHand = $this->onHand($product->id, $data['warehouse_id'], $data['variant_id'] ?? null);
            if ($onHand + $qty < -0.0005) {
                throw ValidationException::withMessages(['qty' => $product->name.': only '.qty($onHand).' in stock at that warehouse, '.qty(-$qty).' needed.']);
            }
        }

        $cost = $qty > 0 ? (float) ($data['unit_cost'] ?? $product->avg_cost) : (float) $product->avg_cost;
        if ($qty > 0 && ($data['update_cost'] ?? true)) {
            $this->updateAverageCost($product, $qty, $cost);
        }

        return StockMovement::create([
            'branch_id' => $data['branch_id'],
            'warehouse_id' => $data['warehouse_id'],
            'product_id' => $product->id,
            'variant_id' => $data['variant_id'] ?? null,
            'rack_id' => $data['rack_id'] ?? null,
            'batch_no' => $data['batch_no'] ?? null,
            'expiry_date' => $data['expiry_date'] ?? null,
            'date' => $data['date'],
            'type' => $data['type'],
            'qty_in' => max(0, $qty),
            'qty_out' => max(0, -$qty),
            'unit_cost' => round($cost, 4),
            'source_type' => $source?->getMorphClass(),
            'source_id' => $source?->getKey(),
            'note' => isset($data['note']) ? mb_substr($data['note'], 0, 255) : null,
            'user_id' => auth()->id(),
        ]);
    }

    /** Undo the movements of a source by writing the opposite lines (the ledger is never edited). */
    public function reverse(Model $source, string $type = 'reversal'): float
    {
        $value = 0.0;
        $movements = StockMovement::where('source_type', $source->getMorphClass())->where('source_id', $source->getKey())
            ->where('type', '!=', $type)->get();
        foreach ($movements as $m) {
            $qty = (float) $m->qty_in - (float) $m->qty_out;
            $value += $qty * (float) $m->unit_cost;
            $this->move([
                'branch_id' => $m->branch_id, 'warehouse_id' => $m->warehouse_id, 'product_id' => $m->product_id,
                'variant_id' => $m->variant_id, 'rack_id' => $m->rack_id, 'batch_no' => $m->batch_no, 'expiry_date' => $m->expiry_date,
                'date' => today(), 'type' => $type, 'qty' => -$qty, 'unit_cost' => (float) $m->unit_cost, 'update_cost' => false,
                'note' => 'Reverses '.$m->type,
            ], $source, true);
        }

        return round($value, 2);
    }

    public function updateAverageCost(Product $product, float $qtyIn, float $unitCost): void
    {
        $onHand = max(0, $this->onHand($product->id));
        $current = (float) $product->avg_cost;
        $newCost = $onHand + $qtyIn > 0 ? (($onHand * $current) + ($qtyIn * $unitCost)) / ($onHand + $qtyIn) : $unitCost;
        $product->forceFill(['avg_cost' => round($newCost, 4)])->saveQuietly();
    }

    public function onHand(int $productId, ?int $warehouseId = null, ?int $variantId = null, ?int $branchId = null): float
    {
        return round((float) StockMovement::where('product_id', $productId)
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->when($variantId, fn ($q) => $q->where('variant_id', $variantId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->sum(DB::raw('qty_in - qty_out')), 3);
    }

    /** Ordered on open sales orders but not delivered yet. */
    public function reserved(int $productId, ?int $warehouseId = null): float
    {
        return round((float) DocumentLine::where('product_id', $productId)
            ->whereHas('document', fn ($q) => $q->where('type', 'sales_order')->whereIn('status', ['approved', 'partial'])
                ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId)))
            ->sum(DB::raw('qty - done_qty')), 3);
    }

    public function available(int $productId, ?int $warehouseId = null): float
    {
        return round($this->onHand($productId, $warehouseId) - $this->reserved($productId, $warehouseId), 3);
    }

    /** Total stock value at average cost (optionally one warehouse). */
    public function value(?int $warehouseId = null, ?int $branchId = null): float
    {
        return round((float) Product::query()->withStock($warehouseId, $branchId)->get(['id', 'avg_cost'])
            ->sum(fn ($p) => (float) $p->on_hand * (float) $p->avg_cost), 2);
    }

    /** Cost of the quantity a document line moves, at today's average. */
    public function lineCost(DocumentLine $line): float
    {
        return round((float) $line->product->avg_cost * (float) $line->qty, 2);
    }

    public static function typeLabel(string $type): string
    {
        return [
            'opening' => 'Opening stock', 'purchase' => 'Purchase receive', 'purchase_return' => 'Purchase return',
            'sale' => 'Sale', 'sales_return' => 'Sales return', 'transfer_in' => 'Transfer in', 'transfer_out' => 'Transfer out',
            'stock_in' => 'Stock in', 'stock_out' => 'Stock out', 'adjustment' => 'Adjustment', 'damage' => 'Damage',
            'wastage' => 'Wastage', 'return' => 'Stock return', 'count' => 'Physical count', 'reversal' => 'Reversal',
        ][$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    public static function forDocument(Document $document): string
    {
        return match ($document->type) {
            'purchase_receive', 'purchase_invoice' => 'purchase',
            'purchase_return' => 'purchase_return',
            'sales_return' => 'sales_return',
            default => 'sale',
        };
    }
}
