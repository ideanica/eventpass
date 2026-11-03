<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('organizer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_name_snapshot')->nullable();
            $table->unsignedBigInteger('entitlement_id')->nullable();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plan_name_snapshot')->nullable();
            $table->unsignedInteger('plan_price_snapshot')->default(0);
            $table->string('transaction_type', 30);
            $table->unsignedInteger('amount')->default(0);
            $table->string('currency', 3)->default('IDR');
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('duration_days')->nullable();
            $table->string('payment_gateway', 30)->default('simulated');
            $table->string('gateway_reference')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['organizer_id', 'created_at']);
            $table->index('status');
            $table->index('event_id');
            $table->index('entitlement_id');
            $table->index('transaction_type');
            $table->foreign('entitlement_id')->references('id')->on('event_entitlements')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
