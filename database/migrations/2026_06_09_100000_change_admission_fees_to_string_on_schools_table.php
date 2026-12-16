<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // [SK-TEST-003 | 2026-12-16] MySQL-only MODIFY ki jagah change(), taake sqlite tests bhi chalein.
        Schema::table('schools', function (Blueprint $table) {
            $table->string('admission_fees')->nullable()->change();
        });
    }

    public function down(): void
    {
        // [SK-TEST-003 | 2026-12-16] Rollback bhi change() se.
        Schema::table('schools', function (Blueprint $table) {
            $table->decimal('admission_fees', 10, 2)->nullable()->change();
        });
    }
};
