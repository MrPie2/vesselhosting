<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Domain extends Model
{
    /**
     * Keep new domain records valid even when a caller omits the status field.
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'expiry_date' => 'datetime',
        'last_registration_attempt_at' => 'datetime',
        'registration_attempts' => 'integer',
    ];

    protected $fillable = [
        'domain',
        'user_id',
        'status',
        'ownership_source',
        'registration_status',
        'dns_status',
        'registration_error',
        'registration_attempts',
        'last_registration_attempt_at',
        'registration_order_item_id',
    ];

    protected $appends = ['name'];

    public function getNameAttribute(): ?string
    {
        return $this->domain;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dnsRecords(): HasMany
    {
        return $this->hasMany(DnsRecord::class);
    }

    /**
     * Hosting accounts attached to this domain.
     */
    public function hosting(): HasMany
    {
        return $this->hasMany(Hosting::class, 'domain_id');
    }

    public function registrationOrderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'registration_order_item_id');
    }
}
