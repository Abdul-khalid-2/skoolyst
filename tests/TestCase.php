<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // [SK-TEST-005 | 2026-12-16] Tests ko npm build (Vite manifest) ki zaroorat na ho.
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    // [SK-TEST-001 | 2026-12-14] Test shuru hone se pehle check: DB sirf sqlite :memory: ho. Warna RefreshDatabase asli
    // (XAMPP/live) DB ke saare tables mita deta hai (cached config bootstrap/cache/config.php se aisa ho chuka hai).
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $connection = (string) config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new \RuntimeException(
                "Test roka gaya: DB '{$connection}' ({$database}) hai, sqlite :memory: nahi. "
                .'Pehle `php artisan config:clear` chalayein, phir test dobara chalayein.'
            );
        }
    }
}
