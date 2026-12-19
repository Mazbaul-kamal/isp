<?php

namespace App\Modules\Resellers\Models;

use App\Modules\Network\Models\Package;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A reseller's own price for a package. wholesale_price is what we charge the reseller;
 * retail_price is what the reseller suggests to its customers (shown in its panel).
 *
 * @property int $id
 * @property int $reseller_id
 * @property int $package_id
 * @property string $wholesale_price
 * @property string|null $retail_price
 * @property-read Package|null $package
 */
#[Fillable(['reseller_id', 'package_id', 'wholesale_price', 'retail_price'])]
class ResellerPackagePrice extends Model
{
    protected function casts(): array
    {
        return [
            'wholesale_price' => 'decimal:2',
            'retail_price' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Reseller, $this>
     */
    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class)->withTrashed();
    }
}
