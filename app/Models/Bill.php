<?php

namespace App\Models;

use Database\Factories\BillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'project_id',
    'vendor',
    'bill_number',
    'bill_date',
    'stated_total',
    'notes',
    'attachments',
])]
class Bill extends Model
{
    /** @use HasFactory<BillFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'bill_date' => 'date',
            'stated_total' => 'decimal:2',
            'attachments' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BillItem::class);
    }

    public function grossTotal(): float
    {
        return BillItem::totalFor($this->items());
    }

    /**
     * Printed total when entered; otherwise the sum of line items.
     */
    public function effectiveTotal(): float
    {
        if ($this->stated_total !== null) {
            return (float) $this->stated_total;
        }

        return $this->grossTotal();
    }

    public function hasStatedTotalMismatch(): bool
    {
        if ($this->stated_total === null) {
            return false;
        }

        return abs((float) $this->stated_total - $this->grossTotal()) >= 0.01;
    }

    /**
     * @param  Builder<Bill>  $query
     * @return Builder<Bill>
     */
    public function scopeStatedTotalMismatched(Builder $query): Builder
    {
        return $query
            ->whereNotNull('stated_total')
            ->whereRaw(
                'ABS(stated_total - COALESCE((
                    SELECT SUM(quantity * unit_price)
                    FROM bill_items
                    WHERE bill_items.bill_id = bills.id
                ), 0)) >= 0.01',
            );
    }

    public function hasAttachments(): bool
    {
        return count($this->attachments ?? []) > 0;
    }

    /**
     * @param  Builder<Bill>  $query
     * @return Builder<Bill>
     */
    public function scopeWithoutAttachments(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereNull('attachments')
                ->orWhere('attachments', '[]')
                ->orWhere('attachments', '');
        });
    }

    /**
     * @param  Builder<Bill>  $query
     * @return Builder<Bill>
     */
    public function scopeWithAttachments(Builder $query): Builder
    {
        return $query
            ->whereNotNull('attachments')
            ->where('attachments', '!=', '[]')
            ->where('attachments', '!=', '');
    }

    public function returnedTotal(): float
    {
        return BillItem::totalFor($this->items()->returned());
    }

    public function waivedTotal(): float
    {
        return BillItem::totalFor($this->items()->waived());
    }

    public function chargeableTotal(): float
    {
        return BillItem::totalFor($this->items()->active());
    }
}
