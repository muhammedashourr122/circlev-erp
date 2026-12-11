<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;

class CreateOwner extends Command
{
    protected $signature = 'shop:create-owner {email} {--name=Owner}';

    protected $description = 'Create the single owner login (there is no public registration).';

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (User::query()->where('email', $email)->exists()) {
            $this->error('A user with this email already exists. Use shop:reset-password.');

            return self::FAILURE;
        }

        $plain = password('Password (min 10 chars)', required: true);

        if (mb_strlen($plain) < 10) {
            $this->error('Password too short.');

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $this->option('name'),
            'email' => $email,
            'password' => Hash::make($plain),
            'email_verified_at' => now(),
        ]);

        $this->info('Owner created.');

        return self::SUCCESS;
    }
}
