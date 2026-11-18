<?php

namespace App\Services\Categories;

use App\Models\Category;
use App\Models\User;
use App\Security\BlindIndex;
use App\Security\PayloadCipher;
use App\Security\UserKeyService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class CategoryService
{
    public function __construct(
        private BlindIndex $blindIndex,
        private PayloadCipher $cipher,
        private UserKeyService $keys,
    ) {}

    /** @return Collection<int, Category> */
    public function list(User $user): Collection
    {
        return $user->categories()->get();
    }

    /** @param array{name: string, type: string} $validated */
    public function create(User $user, array $validated): Category
    {
        $dek = $this->keys->unwrap($user);
        $lookup = $this->nameLookup($dek, $validated['name']);
        $this->ensureAvailable($user, $lookup);
        $category = new Category([
            'name_lookup' => $lookup,
            'payload_version' => 1,
        ]);
        $category->id = $category->newUniqueId();
        $now = now()->toIso8601String();
        $category->encrypted_payload = $this->cipher->encrypt(
            $dek,
            'category',
            $category->id,
            $user->id,
            [
                'name' => $validated['name'],
                'type' => $validated['type'],
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );

        try {
            $user->categories()->save($category);
        } catch (UniqueConstraintViolationException) {
            $this->nameTaken();
        }

        return $category;
    }

    /** @param array{name?: string, type?: string} $validated */
    public function update(User $user, Category $category, array $validated): Category
    {
        $fields = $this->decrypt($user, $category);
        $dek = $this->keys->unwrap($user);

        if (array_key_exists('name', $validated)) {
            $lookup = $this->nameLookup($dek, $validated['name']);
            $this->ensureAvailable($user, $lookup, $category->id);
            $category->name_lookup = $lookup;
            $fields['name'] = $validated['name'];
        }

        if (array_key_exists('type', $validated)) {
            $fields['type'] = $validated['type'];
        }

        $fields['updated_at'] = now()->toIso8601String();
        $category->encrypted_payload = $this->cipher->encrypt(
            $dek,
            'category',
            $category->id,
            $user->id,
            $fields,
            $category->payload_version,
        );

        try {
            $category->save();
        } catch (UniqueConstraintViolationException) {
            $this->nameTaken();
        }

        return $category;
    }

    public function findOwned(User $user, string $id): Category
    {
        return $user->categories()->whereKey($id)->firstOrFail();
    }

    public function delete(User $user, Category $category): void
    {
        if ($category->budgetAllocations()->exists() || $category->expenses()->exists()) {
            throw new HttpResponseException(response()->json(['code' => 'category_in_use'], 409));
        }

        $category->delete();
    }

    public function merge(User $user, Category $source, Category $target): void
    {
        if ($source->id === $target->id) {
            throw ValidationException::withMessages(['target_category_id' => ['different_category_required']]);
        }

        DB::transaction(function () use ($user, $source, $target): void {
            $locked = $user->categories()->whereKey([$source->id, $target->id])->lockForUpdate()->get()->keyBy('id');
            if ($locked->count() !== 2) {
                abort(404);
            }

            $sourceType = $this->decrypt($user, $locked[$source->id])['type'];
            $targetType = $this->decrypt($user, $locked[$target->id])['type'];
            if ($sourceType !== $targetType) {
                throw ValidationException::withMessages(['target_category_id' => ['matching_category_type_required']]);
            }

            $locked[$source->id]->budgetAllocations()->update(['category_id' => $target->id]);
            $locked[$source->id]->expenses()->update(['category_id' => $target->id]);
            $locked[$source->id]->delete();
        });
    }

    /** @return array{name: string, type: string, created_at: string, updated_at: string} */
    public function decrypt(User $user, Category $category): array
    {
        /** @var array{name: string, type: string, created_at: string, updated_at: string} */
        return $this->cipher->decrypt(
            $this->keys->unwrap($user),
            'category',
            $category->id,
            $user->id,
            $category->encrypted_payload,
            $category->payload_version,
        );
    }

    private function nameLookup(string $dek, string $name): string
    {
        return $this->blindIndex->forUser($dek, 'category-name', mb_strtolower($name));
    }

    private function ensureAvailable(User $user, string $lookup, ?string $exceptId = null): void
    {
        $query = $user->categories()->where('name_lookup', $lookup);

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        if ($query->exists()) {
            $this->nameTaken();
        }
    }

    private function nameTaken(): never
    {
        throw ValidationException::withMessages(['name' => ['category_name_taken']]);
    }
}
