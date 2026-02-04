<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DispatchOutboxProcessor extends Model
{
    use HasFactory;
    protected $table = 'dispatch_outbox_processor';

    protected $fillable = [
        'tenant_id',
        'target_id',
        'command_id',
        'status',
        'processed_at'
    ];

    protected $casts = [
        'processed_at' => 'datetime',
    ];

}
