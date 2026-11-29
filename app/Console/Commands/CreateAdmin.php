<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdmin extends Command
{
    protected $signature = 'office:admin {email? : email untuk login} {--name=Rome}';

    protected $description = 'Buat atau ganti password akun admin untuk membuka halaman kantor';

    public function handle(): int
    {
        $email = $this->argument('email') ?? $this->ask('Email admin');
        $password = $this->secret('Password (minimal 10 karakter)');

        if (strlen((string) $password) < 10) {
            $this->error('Password terlalu pendek, minimal 10 karakter.');

            return self::FAILURE;
        }

        if ($password !== $this->secret('Ulangi password')) {
            $this->error('Password tidak sama.');

            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            ['name' => $this->option('name'), 'password' => Hash::make($password)],
        );

        $this->info(($user->wasRecentlyCreated ? 'Admin dibuat: ' : 'Password diperbarui: ').$email);

        return self::SUCCESS;
    }
}
