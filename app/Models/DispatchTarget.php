<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DispatchTarget extends Model
{
    protected $table = 'dispatch_targets';

    protected $fillable = [
        'tenant_id',
        'target_id',
        'last_applied_sequence',
        'last_hash'
    ];
}
