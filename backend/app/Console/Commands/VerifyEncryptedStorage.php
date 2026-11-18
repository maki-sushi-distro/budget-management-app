<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Security\UserDataKeyRotationService;
use Illuminate\Console\Command;
use Throwable;

class VerifyEncryptedStorage extends Command
{
    protected $signature = 'data:verify-encrypted-storage';

    protected $description = 'Verify every encrypted payload can be authenticated and decrypted';

    public function handle(UserDataKeyRotationService $rotation): int
    {
        $checked = 0;

        try {
            User::query()->each(function (User $user) use ($rotation, &$checked): void {
                $rotation->verify($user);
                $checked++;
            });
        } catch (Throwable) {
            $this->error('Encrypted-storage verification failed; no payload values were printed.');

            return self::FAILURE;
        }

        $this->info("Encrypted storage verified for {$checked} user records.");

        return self::SUCCESS;
    }
}
