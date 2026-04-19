<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('integration_client_id')->constrained('integration_clients');
            $table->string('external_ref_id');
            $table->string('pickup_address');
            $table->decimal('pickup_latitude', 10, 7);
            $table->decimal('pickup_longitude', 10, 7);
            $table->string('dropoff_address');
            $table->decimal('dropoff_latitude', 10, 7);
            $table->decimal('dropoff_longitude', 10, 7);
            $table->string('package_type')->nullable();
            $table->decimal('package_weight_kg', 8, 2)->default(0);
            $table->text('package_notes')->nullable();
            $table->string('status')->default('created');
            $table->string('failure_reason')->nullable();
            $table->unsignedInteger('eta_minutes')->nullable();
            $table->timestamps();

            $table->unique(['integration_client_id', 'external_ref_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
