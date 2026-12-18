<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One line of an invoice. The source is what was billed (package change, shift, charge…).
 *
 * @property int $id
 * @property int $invoice_id
 * @property string $type
 * @property string $description
 * @property string $amount
 * @property string|null $source_type
 * @property int|null $source_id
 */
#[Fillable(['invoice_id', 'type', 'description', 'amount', 'source_type', 'source_id'])]
class InvoiceItem extends Model
{
    public const TYPES = [
        'package' => 'Monthly package',
        'prorata' => 'Package change',
        'shift' => 'Shifting charge',
        'connection' => 'Connection charge',
        'reconnection' => 'Reconnection fee',
        'equipment' => 'Equipment',
        'other' => 'Other',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
