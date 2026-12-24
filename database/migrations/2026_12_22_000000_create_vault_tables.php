<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->string('tag', 20)->nullable();
            $table->string('name');
            $table->json('fields');
            $table->text('secrets')->nullable(); // đã mã hóa bằng VAULT_KEY
            $table->timestamps();
        });

        Schema::create('shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('email_key')->index();
            $table->timestamps();
            $table->unique(['item_id', 'email_key']);
        });

        Schema::create('passkeys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('credential_id', 1400)->unique();
            $table->text('public_key');
            $table->unsignedBigInteger('counter')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passkeys');
        Schema::dropIfExists('shares');
        Schema::dropIfExists('items');
        Schema::dropIfExists('companies');
    }
};
