<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /**
         * tenant_id 
         * taraget_id
         * last_applied_sequence
         * last_hash for storing hash
         */
        Schema::create('dispatch_targets', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('tenant_id')->index();
            $table->string('target_id')->index();

            $table->unsignedBigInteger('last_applied_sequence')->default(0);
            $table->string('last_hash', 64);

            $table->timestamps();

            $table->unique(['tenant_id', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispatch_targets');
    }
};
