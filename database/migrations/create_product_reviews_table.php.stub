<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Misaf\VendraSupport\Tenancy\TenantSchema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_reviews', function (Blueprint $table): void {
            $table->id();
            TenantSchema::addTenantColumn($table);
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->json('body')->nullable();
            $table->boolean('published')->default(false);
            $table->timestampsTz();

            $table->index(TenantSchema::tenantIndex(['product_id', 'published']));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reviews');
    }
};
