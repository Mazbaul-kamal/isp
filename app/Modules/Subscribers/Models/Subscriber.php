<?php

namespace App\Modules\Subscribers\Models;

use App\Models\User;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\LedgerEntry;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\SubscriberCharge;
use App\Modules\Core\Models\Upazila;
use App\Modules\Network\Models\NetworkNode;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Resellers\Models\Reseller;
use App\Modules\Support\Models\Ticket;
use Database\Factories\SubscriberFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * An ISP customer and their internet connection.
 *
 * @property int $id
 * @property string|null $code
 * @property string $name
 * @property string|null $name_bn
 * @property string|null $phone
 * @property string|null $alt_phone
 * @property string|null $email
 * @property string|null $nid
 * @property Carbon|null $dob
 * @property string|null $gender
 * @property string|null $guardian_name
 * @property string|null $address
 * @property int|null $upazila_id
 * @property int|null $zone_id
 * @property int|null $network_node_id
 * @property string|null $port
 * @property string|null $onu_mac
 * @property string|null $onu_serial
 * @property int|null $router_id
 * @property int|null $package_id
 * @property string $connection_type
 * @property string|null $pppoe_username
 * @property string|null $pppoe_password
 * @property string|null $static_ip
 * @property Carbon|null $connection_date
 * @property int|null $billing_day
 * @property Carbon|null $expires_at
 * @property string $status
 * @property Carbon|null $suspended_until
 * @property string $balance
 * @property string $monthly_discount
 * @property int|null $reseller_id
 * @property string|null $sync_status
 * @property Carbon|null $synced_at
 * @property Carbon|null $portal_login_at
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property-read Package|null $package
 * @property-read Router|null $router
 * @property-read Zone|null $zone
 * @property-read Reseller|null $reseller
 */
#[Fillable([
    'name', 'name_bn', 'phone', 'alt_phone', 'email', 'nid', 'dob', 'gender', 'guardian_name',
    'address', 'upazila_id', 'zone_id', 'network_node_id', 'port', 'onu_mac', 'onu_serial',
    'router_id', 'package_id', 'connection_type', 'pppoe_username', 'pppoe_password', 'static_ip',
    'connection_date', 'billing_day', 'expires_at', 'monthly_discount', 'notes', 'reseller_id',
])]
#[Hidden(['pppoe_password', 'remember_token'])]
#[UseFactory(SubscriberFactory::class)]
class Subscriber extends Model implements AuthenticatableContract, HasMedia
{
    /** @use HasFactory<SubscriberFactory> */
    use Authenticatable, HasApiTokens, HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_TERMINATED = 'terminated';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_EXPIRED => 'Expired',
        self::STATUS_SUSPENDED => 'Suspended',
        self::STATUS_TERMINATED => 'Terminated',
    ];

    public const GENDERS = ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];

    /** Media collections: one photo, NID front/back, other documents. */
    public const DOCUMENTS = ['photo' => 'Photo', 'nid' => 'NID copy', 'documents' => 'Other documents'];

    protected function casts(): array
    {
        return [
            'pppoe_password' => 'encrypted',
            'dob' => 'date',
            'connection_date' => 'date',
            'expires_at' => 'date',
            'suspended_until' => 'date',
            'synced_at' => 'datetime',
            'portal_login_at' => 'datetime',
            'balance' => 'decimal:2',
            'monthly_discount' => 'decimal:2',
            'billing_day' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'name', 'name_bn', 'phone', 'alt_phone', 'email', 'nid', 'address', 'zone_id', 'network_node_id', 'port',
                'onu_mac', 'onu_serial', 'router_id', 'package_id', 'pppoe_username', 'static_ip', 'billing_day',
                'expires_at', 'status', 'monthly_discount',
            ])
            ->logOnlyDirty()->dontLogEmptyChanges()->useLogName('subscribers');
    }

    public function registerMediaCollections(): void
    {
        $images = ['image/jpeg', 'image/png', 'image/webp'];

        $this->addMediaCollection('photo')->useDisk('local')->singleFile()->acceptsMimeTypes($images);
        $this->addMediaCollection('nid')->useDisk('local')->onlyKeepLatest(2)->acceptsMimeTypes([...$images, 'application/pdf']);
        $this->addMediaCollection('documents')->useDisk('local')->acceptsMimeTypes([...$images, 'application/pdf']);
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Router, $this>
     */
    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Zone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class)->withTrashed();
    }

    /**
     * @return BelongsTo<NetworkNode, $this>
     */
    public function networkNode(): BelongsTo
    {
        return $this->belongsTo(NetworkNode::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Upazila, $this>
     */
    public function upazila(): BelongsTo
    {
        return $this->belongsTo(Upazila::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<SubscriberStatusLog, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(SubscriberStatusLog::class)->latest('id');
    }

    /**
     * @return HasMany<SubscriberPackageChange, $this>
     */
    public function packageChanges(): HasMany
    {
        return $this->hasMany(SubscriberPackageChange::class)->latest('id');
    }

    /**
     * @return HasMany<SubscriberShift, $this>
     */
    public function shifts(): HasMany
    {
        return $this->hasMany(SubscriberShift::class)->latest('id');
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<LedgerEntry, $this>
     */
    public function ledger(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    /**
     * @return BelongsTo<Reseller, $this>
     */
    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class)->withTrashed();
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * @return HasMany<SubscriberCharge, $this>
     */
    public function charges(): HasMany
    {
        return $this->hasMany(SubscriberCharge::class);
    }

    /**
     * @return HasMany<NetworkSyncLog, $this>
     */
    public function syncLogs(): HasMany
    {
        return $this->hasMany(NetworkSyncLog::class)->latest('id');
    }

    public function localName(): string
    {
        return app()->getLocale() === 'bn' && $this->name_bn ? $this->name_bn : $this->name;
    }

    public function isTerminated(): bool
    {
        return $this->status === self::STATUS_TERMINATED;
    }

    /**
     * Whether the subscriber should have internet right now.
     */
    public function shouldBeOnline(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Whether the subscriber has an account on a router to keep in sync.
     */
    public function hasNetworkAccount(): bool
    {
        return $this->router_id !== null
            && ! in_array($this->status, [self::STATUS_PENDING, self::STATUS_TERMINATED], true)
            && ($this->connection_type === 'static' ? filled($this->static_ip) : filled($this->pppoe_username));
    }

    public function photoUrl(): ?string
    {
        $photo = $this->getFirstMedia('photo');

        return $photo ? route('subscribers.media', [$this, $photo]) : null;
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).mb_substr($words[1] ?? '', 0, 1));
    }

    /**
     * Limit to the zone chosen in the top-bar switcher (including its sub-zones).
     *
     * @param  Builder<self>  $query
     */
    public function scopeInSelectedZone(Builder $query): void
    {
        $zoneId = session('zone_id');

        if ($zoneId && ($zone = Zone::query()->find($zoneId))) {
            $query->whereIn('zone_id', [$zone->id, ...$zone->descendantIds()]);
        }
    }
}
