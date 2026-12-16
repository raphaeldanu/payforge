<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('merchant_api_credentials', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_detail_id')
                ->constrained('merchant_details')
                ->restrictOnDelete();

            $table->string('name', 100);

            $table->foreignId('replacement_for_id')
                ->nullable()
                ->constrained('merchant_api_credentials')
                ->restrictOnDelete();

            $table->string('environment', 20);
            $table->string('public_key', 100);
            $table->text('secret_key');

            $table->string('status', 20)->default('active');

            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();

            $table->timestamps();

            $table->index([
                'merchant_detail_id',
                'environment',
                'status',
            ]);

            $table->unique('replacement_for_id');
            $table->unique(
                'public_key',
                'merchant_api_credentials_public_key_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('merchant_api_credentials');
    }
};
