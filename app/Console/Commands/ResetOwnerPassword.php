<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;

class ResetOwnerPassword extends Command
{
    protected $signature = 'shop:reset-password {email}';

    protected $description = 'Reset a login password from the laptop itself (no email reset on an offline machine).';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No such user.');

            return self::FAILURE;
        }

        $plain = password('New password (min 10 chars)', required: true);

        if (mb_strlen($plain) < 10) {
            $this->error('Password too short.');

            return self::FAILURE;
        }

        $user->forceFill(['password' => Hash::make($plain)])->save();
        $this->info('Password updated.');

        return self::SUCCESS;
    }
}
