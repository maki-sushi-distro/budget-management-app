<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_data_keys', function (Blueprint $table): void {
            $table->foreignUuid('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->text('wrapped_dek');
            $table->string('kek_version', 32);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_data_keys');
    }
};
