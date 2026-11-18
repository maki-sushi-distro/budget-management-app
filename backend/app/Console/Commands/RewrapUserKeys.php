<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Security\EncryptionKeyring;
use App\Security\UserKeyService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class RewrapUserKeys extends Command
{
    protected $signature = 'data:rewrap-user-keys {--to= : Configured KEK version}';

    protected $description = 'Rewrap every user data key with a configured KEK';

    public function handle(EncryptionKeyring $keyring, UserKeyService $keys): int
    {
        $target = (string) $this->option('to');

        try {
            $keyring->kek($target);
            DB::transaction(function () use ($keys, $target): void {
                User::query()->lockForUpdate()->each(fn (User $user) => $keys->rewrap($user, $target));
            });
        } catch (Throwable) {
            $this->error('Key rewrap failed; no secret values were printed.');

            return self::FAILURE;
        }

        $this->info('User data keys rewrapped successfully.');

        return self::SUCCESS;
    }
}
