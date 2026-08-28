<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickle_courts', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. "Court 1 (Championship)"
            $table->decimal('hourly_rate', 10, 2)->default(350.00);
            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);
            $table->string('surface_type')->default('Pro Cushion Acrylic');
            $table->boolean('is_indoor')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courts');
    }
};
