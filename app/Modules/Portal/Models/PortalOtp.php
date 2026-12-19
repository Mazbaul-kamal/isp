<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A one-time sign-in code sent by SMS. Only a hash of the code is stored.
 *
 * @property int $id
 * @property string $phone
 * @property string $code_hash
 * @property int $attempts
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 * @property string|null $ip
 * @property Carbon|null $created_at
 */
#[Fillable(['phone', 'code_hash', 'expires_at', 'ip'])]
class PortalOtp extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['attempts' => 'integer', 'expires_at' => 'datetime', 'used_at' => 'datetime'];
    }
}
