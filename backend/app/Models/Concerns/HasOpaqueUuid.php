<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

trait HasOpaqueUuid
{
    use HasUuids;

    public function newUniqueId(): string
    {
        return Str::uuid()->toString();
    }
}
