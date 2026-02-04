<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use App\Models\DispatchCommand;
use Illuminate\Queue\SerializesModels;
use App\Models\DispatchOutboxProcessor;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class ProcessDataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    protected $data;
    public function __construct($data)
    {
        $this->data = $data;
    }
    public function handle()
    {
        // Process the data and create records
        DispatchOutboxProcessor::create([
            'tenant_id'  => $this->data['tenant_id'],
            'target_id'  => $this->data['target_id'],
            'command_id' => $this->data['command_id'],
            'status_id'   => 'PENDING',
            'processed_at' => null,
        ]);

        DispatchCommand::create([
            'tenant_id'  => $this->data['tenant_id'],
            'target_id'  => $this->data['target_id'],
            'command_id' => $this->data['command_id'],
            'sequence'   => (int) $this->data['sequence'],
            'type'       => $this->data['type'],
            'issued_at'  => $this->data['issued_at'] ?? null,
            'payload'    => $this->data['payload'] ?? null,
            'decision'   => 'applied',
            'trace_id'   => $this->data['trace_id'],
            'request_hash' => $this->data['request_hash'],
            'previous_hash' => $this->data['previous_hash'],
            'hash' => $this->data['hash'],
        ]);
    }
}
