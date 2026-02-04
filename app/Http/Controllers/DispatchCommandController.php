<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use App\Jobs\ProcessDataJob;
use Illuminate\Http\Request;
use App\Models\DispatchTarget;
use App\Models\DispatchCommand;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use App\Models\DispatchOutboxProcessor;
use App\Services\DownstreamActionService;

class DispatchCommandController extends Controller
{
    /**
     * Intake a dispatch command.
     *
     * @param  Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();
            $traceId = (string) Str::uuid();

            // Property A: X-Tenant-Id header is required and must be a non-empty string
            $tenantId = (string) $request->header('X-Tenant-Id');
            if (trim($tenantId) === '') {
                return response()->json([
                    'message' => 'X-Tenant-Id header is required.',
                ], 400);
            }

            // Request Validate
            $validated = $request->validate([
                'command_id' => ['required', 'uuid'],
                'target_id'  => ['required', 'string', 'max:255'],
                'sequence'   => ['required', 'integer', 'min:0'],
                'type'       => ['required', 'string', 'in:ARM,DISARM,STOP'],
                'issued_at'  => ['nullable', 'date'],
                'payload'    => ['nullable', 'array'],
            ]);

            // Logging for Audit Log
            Log::info('dispatch.intake.start', [
                'trace_id'   => $traceId,
                'tenant_id'  => $tenantId,
                'target_id'  => $validated['target_id'],
                'command_id' => $validated['command_id'],
                'sequence'   => (int) $validated['sequence'],
                'type'       => $validated['type'],
            ]);

            // Getting Dispatch Target or Create if not exists (Idempotent)
            $target = DispatchTarget::firstOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'target_id' => $validated['target_id'],
                ],
                [
                    'last_applied_sequence' => 0,
                ]
            )->lockForUpdate();

            // Once Dispatch Target is locked, check for duplicate command
            $alreadyExists = DispatchCommand::where('tenant_id', $tenantId)
                ->where('target_id', $validated['target_id'])
                ->where('command_id', $validated['command_id'])
                ->exists();

            // If duplicate, log and return duplicate response
            if ($alreadyExists) {
                Log::info('dispatch.intake.decision', [
                    'trace_id'  => $traceId,
                    'tenant_id' => $tenantId,
                    'target_id' => $validated['target_id'],
                    'decision'  => 'duplicate',
                ]);

                return response()->json([
                    'status'     => 'duplicate',
                    'command_id' => $validated['command_id'],
                    'target_id'  => $validated['target_id'],
                    'sequence'   => (int) $validated['sequence'],
                    'trace_id'   => $traceId,
                ], 200);
            }
            // If Last Applied Sequence is greater than incoming command's sequence, it's a stale command
            elseif ($target->last_applied_sequence > (int) $validated['sequence']) {
                Log::info('dispatch.intake.decision', [
                    'trace_id'  => $traceId,
                    'tenant_id' => $tenantId,
                    'target_id' => $validated['target_id'],
                    'decision'  => 'ignored_out_of_order',
                ]);

                return response()->json([
                    'status'     => 'ignored_out_of_order',
                    'command_id' => $validated['command_id'],
                    'target_id'  => $validated['target_id'],
                    'sequence'   => (int) $validated['sequence'],
                    'trace_id'   => $traceId,
                ], 200);
            }

            $target->last_applied_sequence = (int) $validated['sequence'];
            $target->last_hash = Hash::make($traceId);
            $target->save();

            // Queue the job for processing
            ProcessDataJob::dispatch([
                'tenant_id'  => $tenantId,
                'target_id'  => $validated['target_id'],
                'command_id' => $validated['command_id'],
                'sequence'   => (int) $validated['sequence'],
                'type'       => $validated['type'],
                'issued_at'  => $validated['issued_at'] ?? null,
                'payload'    => $validated['payload'] ?? null,
                'decision'   => 'applied',
                'trace_id'   => $traceId,
                'request_hash' => Hash::make(json_encode($request->all())),
                'previous_hash' => Hash::make($target->last_hash),
                'hash' => Hash::make($traceId . $target->last_hash),
            ])->onQueue('dispatch_commands');

            // Logging for Audit Log
            Log::info('dispatch.intake.decision', [
                'trace_id'  => $traceId,
                'tenant_id' => $tenantId,
                'target_id' => $validated['target_id'],
                'decision'  => 'applied',
            ]);

            DB::commit();
            return response()->json([
                'status'     => 'applied',
                'command_id' => $validated['command_id'],
                'target_id'  => $validated['target_id'],
                'sequence'   => (int) $validated['sequence'],
                'trace_id'   => $traceId,
            ], 201);
        } catch (\Exception $e) {
            // Logging for Audit Log
            Log::info('dispatch.intake.failed', $request->all());
            Log::error('Failed to commit transaction', ['error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Failed to commit transaction.',
            ], 500);
        }
    }
}
