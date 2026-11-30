<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Test yang mengosongkan database hanya boleh jalan di database khusus test
     * (sqlite :memory: atau nama berakhiran _testing). Tanpa pengaman ini, config
     * yang ter-cache bisa membuat test menghapus isi database aplikasi.
     */
    protected function setUpTraits()
    {
        $uses = array_flip(class_uses_recursive(static::class));

        if (isset($uses[RefreshDatabase::class]) || isset($uses[DatabaseMigrations::class]) || isset($uses[DatabaseTruncation::class])) {
            $koneksi = config('database.default');
            $database = (string) config("database.connections.{$koneksi}.database");

            if ($database !== ':memory:' && ! str_ends_with($database, '_testing')) {
                throw new RuntimeException(
                    "Test dihentikan: database \"{$database}\" bukan database khusus test. "
                    . 'Pakai sqlite :memory: atau database berakhiran _testing.'
                );
            }
        }

        return parent::setUpTraits();
    }
}
