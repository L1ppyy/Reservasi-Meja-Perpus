<?php

namespace Tests;

use Illuminate\\Foundation\\Application;
use Illuminate\\Foundation\\Testing\\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pastikan test tidak pernah memakai database aplikasi/produksi.
     *
     * Pemeriksaan dilakukan saat aplikasi test dibuat, sebelum trait seperti
     * RefreshDatabase atau DatabaseMigrations menjalankan query migrasi.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        if (!$app->environment('testing')) {
            throw new RuntimeException(
                'Pengujian dihentikan: APP_ENV harus bernilai "testing".'
            );
        }

        $connectionName = $app['config']->get('database.default');
        $connection = $app['config']->get("database.connections.{$connectionName}", []);
        $driver = $connection['driver'] ?? null;

        if ($driver === 'mysql') {
            $database = (string) ($connection['database'] ?? '');

            // Izinkan database utama test dan database paralel Laravel, mis. *_test_1.
            if (!preg_match('/_test(?:_\\d+)?$/i', $database)) {
                throw new RuntimeException(
                    'Pengujian dihentikan demi keamanan: database MySQL yang dipilih '
                    . '("' . ($database !== '' ? $database : '(kosong)') . '") bukan database khusus test. '
                    . 'Gunakan nama yang berakhiran "_test", misalnya "reservasi_meja_test". '
                    . 'Jangan arahkan PHPUnit ke database aplikasi.'
                );
            }
        } elseif ($driver === 'sqlite') {
            $database = (string) ($connection['database'] ?? '');

            if ($database !== ':memory:') {
                throw new RuntimeException(
                    'Pengujian dihentikan demi keamanan: koneksi SQLite untuk test '
                    . 'harus menggunakan database sementara ":memory:".'
                );
            }
        } else {
            throw new RuntimeException(
                'Pengujian dihentikan: driver database "' . ($driver ?? '(tidak diketahui)')
                . '" belum diizinkan untuk lingkungan test. Gunakan MySQL khusus test '
                . 'atau SQLite ":memory:".'
            );
        }

        return $app;
    }
}
