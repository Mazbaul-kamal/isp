<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Upazila extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function localName(): string
    {
        return app()->getLocale() === 'bn' ? $this->bn_name : $this->name;
    }
}
