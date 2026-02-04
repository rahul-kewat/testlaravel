<?php

namespace App\Console\Commands;

use App\Models\DispatchAction;
use Illuminate\Console\Command;
use App\Models\DispatchOutboxProcessor;
use App\Services\DownstreamActionService;

class ProcessDispatchOutbox extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:process-dispatch-outbox';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        while(true){
            try {
                // Process the outbox
                $this->info('Processing dispatch outbox...');
                // Here you would typically call a service that processes the outbox
                // For example: app(DispatchOutboxProcessor::class)->process();
                $dispatchedItem = DispatchOutboxProcessor::where('status_id', 'PENDING')->first();
                if (!$dispatchedItem) {
                    $this->info('No pending dispatch outbox items found.');
                    sleep(60); // Sleep for 60 seconds before checking again
                    continue;
                }
                else{
                    try{
                        // Call the downstream action service to execute the command
                        app(DownstreamActionService::class)->execute([
                            'tenant_id'  => $dispatchedItem->tenant_id,
                            'target_id'  => $dispatchedItem->target_id,
                            'command_id' => $dispatchedItem->command_id
                        ]);
                        DispatchAction::create([
                            'tenant_id'  => $dispatchedItem->tenant_id,
                            'target_id'  => $dispatchedItem->target_id,
                            'command_id' => $dispatchedItem->command_id,
                            'type'       => 'EXECUTED',
                            'sequence'   => 1, 
                            'trace_id'   => null,
                            'executed_at'=> now(),
                        ]);
                        $dispatchedItem->status_id = 'COMPLETED';
                        $dispatchedItem->processed_at = now();
                        $dispatchedItem->save();
                    } catch (\Exception $e) {
                        Log::error('dispatch.outbox.process.service.error', [
                            'tenant_id'  => $dispatchedItem->tenant_id,
                            'target_id'  => $dispatchedItem->target_id,
                            'command_id' => $dispatchedItem->command_id,
                            'error'      => $e->getMessage(),
                        ]);
                        DispatchAction::create([
                            'tenant_id'  => $dispatchedItem->tenant_id,
                            'target_id'  => $dispatchedItem->target_id,
                            'command_id' => $dispatchedItem->command_id,
                            'type'       => 'FAILED',
                            'sequence'   => 1,
                            'trace_id'   => null,
                            'executed_at'=> now(),
                        ]);

                        $dispatchedItem->status_id = 'FAILED';
                        $dispatchedItem->processed_at = now();
                        $dispatchedItem->save();
                    }
                    
                }
                // Sleep for a while before checking again
                sleep(60); // Sleep for 60 seconds
            } catch (\Exception $e) {
                Log::error('dispatch.outbox.process.error', $dispatchedItem ? [
                    'tenant_id'  => $dispatchedItem->tenant_id,
                    'target_id'  => $dispatchedItem->target_id,
                    'command_id' => $dispatchedItem->command_id,
                    'error'      => $e->getMessage(),
                ] : ['error' => $e->getMessage()]);
                $this->error('Error processing dispatch outbox: ' . $e->getMessage());
                // Optionally, you can log the error or take other actions
            }
        }
    }
}
