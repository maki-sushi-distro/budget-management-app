<?php

namespace App\Services\Categories;

use App\Models\Category;
use App\Models\User;
use App\Security\BlindIndex;
use App\Security\PayloadCipher;
use App\Security\UserKeyService;
use Illuminate\Support\Str;

final readonly class DefaultCategoryService
{
    private const DEFAULTS = [
        'Meals' => 'meal',
        'Transportation' => 'general',
        'Education' => 'general',
        'Shopping' => 'general',
        'Subscriptions' => 'general',
        'Other' => 'general',
    ];

    public function __construct(
        private BlindIndex $blindIndex,
        private PayloadCipher $cipher,
        private UserKeyService $keys,
    ) {}

    public function seed(User $user): void
    {
        $dek = $this->keys->unwrap($user);
        $now = now()->toIso8601String();

        foreach (self::DEFAULTS as $name => $type) {
            $lookup = $this->blindIndex->forUser($dek, 'category-name', Str::lower($name));

            if ($user->categories()->where('name_lookup', $lookup)->exists()) {
                continue;
            }

            $category = new Category([
                'name_lookup' => $lookup,
                'payload_version' => 1,
            ]);
            $category->id = $category->newUniqueId();
            $category->encrypted_payload = $this->cipher->encrypt(
                $dek,
                'category',
                $category->id,
                $user->id,
                [
                    'name' => $name,
                    'type' => $type,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
            $user->categories()->save($category);
        }
    }
}
