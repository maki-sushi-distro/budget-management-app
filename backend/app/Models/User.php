<?php

namespace App\Models;

use App\Models\Concerns\HasOpaqueUuid;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasOpaqueUuid, Notifiable;

    public $timestamps = false;

    protected $fillable = [
        'identity_payload',
        'email_lookup',
        'google_subject_lookup',
        'payload_version',
    ];

    public function dataKey(): HasOne
    {
        return $this->hasOne(UserDataKey::class);
    }

    public function emailVerificationOtp(): HasOne
    {
        return $this->hasOne(EmailVerificationOtp::class);
    }

    public function passwordResetOtp(): HasOne
    {
        return $this->hasOne(PasswordResetOtp::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function monthlyBudgets(): HasMany
    {
        return $this->hasMany(MonthlyBudget::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
