<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispatch_actions', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('tenant_id')->index();
            $table->string('target_id')->index();

            $table->uuid('command_id')->index();
            $table->string('type')->index();
            $table->unsignedBigInteger('sequence')->index();

            $table->uuid('trace_id')->nullable()->index();

            $table->timestamp('executed_at')->nullable();

            $table->timestamps();

            $table->unique(['tenant_id', 'target_id', 'command_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispatch_actions');
    }
};
