<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DispatchCommand extends Model
{
    protected $table = 'dispatch_commands';

    protected $fillable = [
        'tenant_id',
        'target_id',
        'command_id',
        'trace_id',
        'sequence',
        'type',
        'issued_at',
        'payload',
        'decision',
        'request_hash',
        'previous_hash',
        'hash'
    ];

    protected $casts = [
        'payload' => 'array',
        'issued_at' => 'datetime',
    ];
}
