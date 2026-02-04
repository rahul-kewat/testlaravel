<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispatch_commands', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('tenant_id')->index();
            $table->string('target_id')->index();

            $table->uuid('command_id')->index();

            $table->uuid('trace_id')->index(); // uuid per request

            $table->unsignedBigInteger('sequence')->index();
            $table->string('type')->index(); // e.g., 'ARM', 'DISARM', 'STOP'

            $table->timestamp('issued_at')->nullable();
            $table->json('payload')->nullable(); // JSON payload

            $table->string('decision')->nullable(); // e.g., 'APPLIED', 'DUPLICATE', 'IGNORED_OUT_OF_ORDER'

            $table->string('request_hash', 64)->index();
            $table->string('previous_hash', 64)->index();
            $table->string('hash', 64)->index();

            $table->timestamps();

            $table->unique(['tenant_id', 'target_id', 'command_id']);
            $table->index(['tenant_id', 'target_id', 'command_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispatch_commands');
    }
};
