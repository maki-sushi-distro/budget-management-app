<?php

namespace App\Models;

use App\Models\Concerns\HasOpaqueUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Category extends Model
{
    use HasOpaqueUuid;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'name_lookup',
        'encrypted_payload',
        'payload_version',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
