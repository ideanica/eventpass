<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('email')->constrained('users')->nullOnDelete();
            $table->string('invite_token', 64)->nullable()->unique()->after('status');
            $table->timestamp('invited_at')->nullable()->after('invite_token');
            $table->timestamp('joined_at')->nullable()->after('invited_at');
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropUnique(['invite_token']);
            $table->dropColumn(['invited_at', 'joined_at']);
        });
    }
};
