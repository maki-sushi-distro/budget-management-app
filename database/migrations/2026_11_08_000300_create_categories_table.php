<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->char('name_lookup', 64);
            $table->text('encrypted_payload');
            $table->unsignedSmallInteger('payload_version')->default(1);
            $table->unique(['user_id', 'name_lookup']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
