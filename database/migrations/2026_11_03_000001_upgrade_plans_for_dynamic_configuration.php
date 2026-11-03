<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->string('slug', 100)->nullable()->unique()->after('id');
            $table->text('long_description')->nullable()->after('description');

            // Umum
            $table->unsignedInteger('price')->default(0)->after('description');
            $table->string('currency', 3)->default('IDR')->after('price');
            $table->string('billing_type', 30)->default('per_event')->after('currency');
            $table->string('status', 20)->default('active')->after('billing_type');
            $table->unsignedSmallInteger('display_order')->default(0)->after('status');

            // Batas pemakaian (NULL = tanpa batas)
            $table->unsignedInteger('max_invitations')->nullable()->after('max_guests');
            $table->unsignedInteger('max_attendees')->nullable()->after('max_invitations');
            $table->unsignedInteger('max_staff')->nullable()->after('max_attendees');
            $table->unsignedInteger('max_event_duration_days')->nullable()->after('max_staff');
            $table->unsignedInteger('max_qr_codes')->nullable()->after('max_event_duration_days');
            $table->unsignedInteger('max_rsvp_submissions')->nullable()->after('max_qr_codes');
            $table->unsignedInteger('max_checkin_attendees')->nullable()->after('max_rsvp_submissions');

            // Fitur
            $table->boolean('qr_generation')->default(true)->after('max_checkin_attendees');
            $table->boolean('guest_import')->default(true)->after('qr_generation');
            $table->boolean('guest_export')->default(false)->after('guest_import');
            $table->boolean('rsvp')->default(true)->after('guest_export');
            $table->boolean('digital_ticket')->default(true)->after('rsvp');
            $table->boolean('qr_scanner')->default(true)->after('digital_ticket');
            $table->boolean('manual_checkin')->default(true)->after('qr_scanner');
            $table->boolean('attendance_reports')->default(false)->after('manual_checkin');
            $table->boolean('staff_management')->default(false)->after('attendance_reports');
            $table->boolean('custom_branding')->default(false)->after('staff_management');

            // Masa berlaku
            $table->string('validity_type', 20)->default('event_grace')->after('custom_branding');
            $table->unsignedSmallInteger('validity_duration_days')->nullable()->after('validity_type');
            $table->unsignedSmallInteger('grace_period_hours')->nullable()->default(0)->after('validity_duration_days');
            $table->boolean('allow_extension')->default(true)->after('grace_period_hours');
            $table->unsignedSmallInteger('post_event_access_duration_days')->nullable()->default(7)->after('allow_extension');
            $table->json('extra_config')->nullable()->after('post_event_access_duration_days');

            $table->index(['status', 'display_order']);
        });

        $driver = DB::connection()->getDriverName();
        $greatest = in_array($driver, ['sqlite'], true) ? 'MAX' : 'GREATEST';

        // Slug
        DB::table('plans')->whereNull('slug')->orderBy('id')->each(function ($plan) {
            $base = Str::slug($plan->name) ?: 'plan';
            $slug = $base;
            $i = 2;
            while (DB::table('plans')->where('slug', $slug)->where('id', '!=', $plan->id)->exists()) {
                $slug = $base.'-'.$i++;
            }
            DB::table('plans')->where('id', $plan->id)->update(['slug' => $slug]);
        });

        // Backfill sekali jalan per plan (hanya saat slug pertama kali diisi)
        // agar konfigurasi admin tidak pernah ditimpa ulang.
        $greatest = in_array($driver, ['sqlite'], true) ? 'MAX' : 'GREATEST';
        DB::statement("UPDATE plans SET
            max_invitations = NULLIF(max_guests, 0),
            max_attendees = {$greatest}(NULLIF(max_guests, 0) * 2, NULL),
            max_qr_codes = NULLIF(max_guests, 0),
            max_rsvp_submissions = NULLIF(max_guests, 0),
            max_staff = 2,
            max_event_duration_days = 2,
            max_checkin_attendees = {$greatest}(NULLIF(max_guests, 0) * 2, NULL),
            validity_duration_days = 30,
            grace_period_hours = 72,
            post_event_access_duration_days = 7
        WHERE max_invitations IS NULL AND max_guests IS NOT NULL");
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            foreach ([
                'extra_config', 'post_event_access_duration_days', 'allow_extension', 'grace_period_hours',
                'validity_duration_days', 'validity_type', 'custom_branding', 'staff_management',
                'attendance_reports', 'manual_checkin', 'qr_scanner', 'digital_ticket', 'rsvp',
                'guest_export', 'guest_import', 'qr_generation', 'max_checkin_attendees',
                'max_rsvp_submissions', 'max_qr_codes', 'max_event_duration_days', 'max_staff',
                'max_attendees', 'max_invitations', 'display_order', 'status', 'billing_type',
                'currency', 'price', 'long_description', 'slug',
            ] as $column) {
                if (Schema::hasColumn('plans', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
