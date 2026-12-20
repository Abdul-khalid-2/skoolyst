<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// [SK-FEAT-002 | 2026-12-20] school ke WhatsApp button ke kul clicks (sirf ek ginti: date/jagah/branch abhi nahi, Khalid ka faisla)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->unsignedInteger('whatsapp_clicks')->default(0)->after('whatsapp_number');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('whatsapp_clicks');
        });
    }
};
