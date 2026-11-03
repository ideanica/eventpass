<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organizer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('parent_entitlement_id')->nullable();
            $table->string('allocation_source', 30)->default('admin_provision');

            // Snapshot plan (tidak pernah berubah saat plan diedit)
            $table->string('plan_name', 100);
            $table->string('plan_slug', 100)->nullable();
            $table->unsignedInteger('plan_price_snapshot')->default(0);
            $table->string('plan_currency_snapshot', 3)->default('IDR');
            $table->string('plan_billing_type_snapshot', 30)->default('per_event');
            $table->unsignedInteger('max_invitations')->nullable();
            $table->unsignedInteger('max_attendees')->nullable();
            $table->unsignedInteger('max_staff')->nullable();
            $table->unsignedInteger('max_event_duration_days')->nullable();
            $table->unsignedInteger('max_qr_codes')->nullable();
            $table->unsignedInteger('max_rsvp_submissions')->nullable();
            $table->unsignedInteger('max_checkin_attendees')->nullable();
            $table->boolean('qr_generation')->default(true);
            $table->boolean('guest_import')->default(true);
            $table->boolean('guest_export')->default(false);
            $table->boolean('rsvp')->default(true);
            $table->boolean('digital_ticket')->default(true);
            $table->boolean('qr_scanner')->default(true);
            $table->boolean('manual_checkin')->default(true);
            $table->boolean('attendance_reports')->default(false);
            $table->boolean('staff_management')->default(false);
            $table->boolean('custom_branding')->default(false);
            $table->string('validity_type', 20)->default('event_grace');
            $table->unsignedSmallInteger('validity_duration_days')->nullable();
            $table->unsignedSmallInteger('grace_period_hours')->nullable()->default(0);
            $table->boolean('allow_extension')->default(true);
            $table->unsignedSmallInteger('post_event_access_duration_days')->nullable()->default(7);

            // Lifecycle
            $table->string('status', 20)->default('pending');
            $table->string('activation_type', 30)->default('draft_publish');
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->unsignedSmallInteger('extended_count')->default(0);
            $table->timestamp('last_extended_at')->nullable();
            $table->string('payment_status', 20)->default('unpaid');
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->foreignId('assigned_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('suspended_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'status']);
            $table->index(['organizer_id']);
            $table->index(['status', 'expires_at']);
            $table->index(['plan_id']);
            $table->index(['payment_status']);
            $table->foreign('parent_entitlement_id')->references('id')->on('event_entitlements')->nullOnDelete();
        });

        // Satu entitlement "hidup" per event (partial unique index; pgsql + sqlite).
        $driver = DB::connection()->getDriverName();
        if (in_array($driver, ['pgsql', 'sqlite'], true)) {
            DB::statement("CREATE UNIQUE INDEX entitlements_single_live_per_event
                ON event_entitlements (event_id)
                WHERE status IN ('pending','active','grace')");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('event_entitlements');
    }
};
