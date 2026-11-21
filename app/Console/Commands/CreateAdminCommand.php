<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Buat akun administrator dengan kredensial khusus';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Nama administrator'));
        $email = strtolower(trim((string) $this->ask('Email administrator')));
        $memberId = trim((string) $this->ask('ID anggota (opsional, tekan Enter untuk melewati)'));
        $password = $this->secret('Password administrator (minimal 12 karakter)');
        $passwordConfirmation = $this->secret('Ulangi password administrator');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'member_id' => $memberId !== '' ? $memberId : null,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'member_id' => ['nullable', 'string', 'max:30', 'unique:users,member_id'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ], [
            'name.required' => 'Nama administrator wajib diisi.',
            'email.required' => 'Email administrator wajib diisi.',
            'email.email' => 'Format email administrator tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan.',
            'member_id.unique' => 'ID anggota tersebut sudah digunakan.',
            'password.min' => 'Password administrator minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $data = $validator->validated();

        $admin = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'member_id' => $data['member_id'],
            'password' => $data['password'],
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->info("Akun administrator {$admin->email} berhasil dibuat.");

        return self::SUCCESS;
    }
}
