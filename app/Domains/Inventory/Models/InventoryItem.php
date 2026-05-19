<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class InventoryItem extends Model
{
    protected $fillable = [
        'product_id',
        'quantity_available',
        'quantity_reserved',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function reserve(int $quantity): bool
    {
        $updated = DB::table('inventory_items')
            ->where('id', $this->id)
            ->where('quantity_available', '>=', $quantity)
            ->update([
                'quantity_available' => DB::raw("quantity_available - {$quantity}"),
                'quantity_reserved' => DB::raw("quantity_reserved + {$quantity}"),
            ]);

        if ($updated) {
            $this->refresh();
        }

        return $updated > 0;
    }
}
