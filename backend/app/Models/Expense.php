<?php

namespace App\Models;

use App\Models\Concerns\HasOpaqueUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use HasOpaqueUuid;

    public $timestamps = false;

    protected $fillable = ['user_id', 'category_id', 'month_lookup', 'encrypted_payload', 'payload_version'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
