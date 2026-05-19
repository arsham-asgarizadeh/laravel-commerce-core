<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Http\Resources;

use App\Domains\Inventory\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'is_active' => $this->is_active,
            'inventory' => $this->whenLoaded('inventory', fn () => [
                'quantity_available' => $this->inventory->quantity_available,
                'quantity_reserved' => $this->inventory->quantity_reserved,
            ]),
        ];
    }
}
