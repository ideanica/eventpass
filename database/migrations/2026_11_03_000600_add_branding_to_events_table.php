<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // Fitur custom_branding (paket Business): warna aksen + logo yang tampil
            // di halaman tiket digital dan form RSVP milik tamu.
            $table->string('brand_color', 7)->nullable();
            $table->string('brand_logo_url', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['brand_color', 'brand_logo_url']);
        });
    }
};
