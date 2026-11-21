<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_an_admin_with_interactively_supplied_credentials(): void
    {
        $password = 'Strong-Admin-Pass-2026!';

        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama administrator', 'Admin Pengujian')
            ->expectsQuestion('Email administrator', 'admin-command@example.test')
            ->expectsQuestion('ID anggota (opsional, tekan Enter untuk melewati)', 'ADM-CMD-001')
            ->expectsQuestion('Password administrator (minimal 12 karakter)', $password)
            ->expectsQuestion('Ulangi password administrator', $password)
            ->expectsOutputToContain('Akun administrator admin-command@example.test berhasil dibuat.')
            ->assertExitCode(0);

        $admin = User::where('email', 'admin-command@example.test')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertSame('ADM-CMD-001', $admin->member_id);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check($password, $admin->password));
    }

    public function test_command_rejects_a_password_confirmation_mismatch(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama administrator', 'Admin Pengujian')
            ->expectsQuestion('Email administrator', 'admin-invalid@example.test')
            ->expectsQuestion('ID anggota (opsional, tekan Enter untuk melewati)', '')
            ->expectsQuestion('Password administrator (minimal 12 karakter)', 'Strong-Admin-Pass-2026!')
            ->expectsQuestion('Ulangi password administrator', 'Different-Password-2026!')
            ->expectsOutputToContain('Konfirmasi password tidak cocok.')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', [
            'email' => 'admin-invalid@example.test',
        ]);
    }
}
