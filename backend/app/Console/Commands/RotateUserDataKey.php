<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Security\UserDataKeyRotationService;
use Illuminate\Console\Command;
use Throwable;

class RotateUserDataKey extends Command
{
    protected $signature = 'data:rotate-user-key {user : User UUID}';

    protected $description = 'Atomically rotate one user data encryption key';

    public function handle(UserDataKeyRotationService $rotation): int
    {
        try {
            $user = User::query()->findOrFail((string) $this->argument('user'));
            $rotation->rotate($user);
        } catch (Throwable) {
            $this->error('User key rotation failed; no secret values were printed.');

            return self::FAILURE;
        }

        $this->info('User data key rotated successfully.');

        return self::SUCCESS;
    }
}
