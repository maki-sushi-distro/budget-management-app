<?php

namespace App\Http\Resources;

use App\Security\UserIdentityService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $identity = app(UserIdentityService::class)->decrypt($this->resource);

        return [
            'id' => $this->resource->id,
            'name' => $identity['name'],
            'email' => $identity['email'],
            'email_verified' => $identity['email_verified'],
        ];
    }
}
