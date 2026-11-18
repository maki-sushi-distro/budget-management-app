<?php

namespace App\Models;

use App\Models\Concerns\HasOpaqueUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetAllocation extends Model
{
    use HasOpaqueUuid;

    public $timestamps = false;

    protected $fillable = ['monthly_budget_id', 'category_id', 'encrypted_payload', 'payload_version'];

    public function budget(): BelongsTo
    {
        return $this->belongsTo(MonthlyBudget::class, 'monthly_budget_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
