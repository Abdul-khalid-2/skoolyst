<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // [SK-TEST-003 | 2026-12-16] sqlite par bhi enum CHECK hate, warna tests mein naye slugs insert nahi hote.
        Schema::table('branches', function (Blueprint $table) {
            $table->string('school_type', 50)->nullable()->change();
        });

        $map = [
            'Co-Ed' => 'co-education',
            'Boys' => 'boys',
            'Girls' => 'girls',
        ];

        foreach ($map as $from => $to) {
            DB::table('branches')->where('school_type', $from)->update(['school_type' => $to]);
        }
    }

    public function down(): void
    {
        $map = [
            'co-education' => 'Co-Ed',
            'boys' => 'Boys',
            'girls' => 'Girls',
        ];

        foreach ($map as $from => $to) {
            DB::table('branches')->where('school_type', $from)->update(['school_type' => $to]);
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE branches MODIFY school_type ENUM('Co-Ed','Boys','Girls') NULL");
        }
    }
};
