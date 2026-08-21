<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Bootstrap aplikasi dari path proyek secara eksplisit.
     *
     * Tanpa ini Laravel menebak base path dari env APP_BASE_PATH (yang di
     * aplikasi ini berisi subpath URL, mis. "/kageo") sehingga test gagal boot.
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
