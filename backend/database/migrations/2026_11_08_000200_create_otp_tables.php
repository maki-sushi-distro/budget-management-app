<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['email_verification_otps', 'password_reset_otps'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table): void {
                $table->foreignUuid('user_id')->primary()->constrained()->cascadeOnDelete();
                $table->text('encrypted_payload');
                $table->unsignedSmallInteger('payload_version')->default(1);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_otps');
        Schema::dropIfExists('email_verification_otps');
    }
};
