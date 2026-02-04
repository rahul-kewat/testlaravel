<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DispatchAction extends Model
{
    protected $table = 'dispatch_actions';

    protected $fillable = [
        'tenant_id',
        'target_id',
        'command_id',
        'type',
        'sequence',
        'trace_id',
        'executed_at'
    ];
}
