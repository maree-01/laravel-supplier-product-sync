<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = [
        'sku',
        'name',
        'description',
        'price',
        'cost_price',
        'current_stock',
        'incoming_stock',
        'supplier_id',
        'category',
        'brand',
        'attributes',
        'is_active',
        'last_synced_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'current_stock' => 'integer',
        'incoming_stock' => 'integer',
        'attributes' => 'array',
        'is_active' => 'boolean',
        'last_synced_at' => 'datetime',
    ];

    /**
     * Get the supplier that owns the product.
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Scope to filter active products.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by supplier.
     */
    public function scopeBySupplier($query, $supplierId)
    {
        return $query->where('supplier_id', $supplierId);
    }

    /**
     * Get total stock (current + incoming).
     */
    public function getTotalStockAttribute(): int
    {
        return $this->current_stock + $this->incoming_stock;
    }

    /**
     * Check if product needs restocking.
     */
    public function needsRestocking(int $threshold = 10): bool
    {
        return $this->total_stock < $threshold;
    }
}
