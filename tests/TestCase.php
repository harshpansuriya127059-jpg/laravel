<?php

namespace Tests;

use App\Services\BillStore;
use App\Services\TableStore;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected string $testStoragePath;

    protected string $testBillsPath;

    protected function setUp(): void
    {
        parent::setUp();

        $dir = storage_path('framework/testing');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $unique = uniqid('', true);
        $this->testStoragePath = $dir . DIRECTORY_SEPARATOR . 'tables_' . $unique . '.json';
        $this->testBillsPath = $dir . DIRECTORY_SEPARATOR . 'bills_' . $unique . '.json';

        config([
            'tables.storage_path' => $this->testStoragePath,
            'tables.bills_storage_path' => $this->testBillsPath,
        ]);

        $this->app->singleton(TableStore::class, function (): TableStore {
            return new TableStore($this->testStoragePath, true);
        });

        $this->app->singleton(BillStore::class, function (): BillStore {
            return new BillStore($this->testBillsPath);
        });
    }

    protected function tearDown(): void
    {
        if (isset($this->testStoragePath) && is_file($this->testStoragePath)) {
            @unlink($this->testStoragePath);
        }

        if (isset($this->testBillsPath) && is_file($this->testBillsPath)) {
            @unlink($this->testBillsPath);
        }

        parent::tearDown();
    }
}
