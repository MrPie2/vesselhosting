<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $table = 'plans';

    // The plans table was created without created_at/updated_at columns.
    public $timestamps = false;

    protected $fillable = [
        'name',
        'bandwidth',
        'amount',
        'cpanel_package',
        'cpanel_planid',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];
}
