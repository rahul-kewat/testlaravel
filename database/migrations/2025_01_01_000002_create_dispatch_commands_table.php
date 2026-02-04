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

            $table->unsignedBigInteger('sequence')->index();
            $table->string('type')->index();

            $table->timestamp('issued_at')->nullable();
            $table->json('payload')->nullable();

            $table->string('decision')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispatch_commands');
    }
};
