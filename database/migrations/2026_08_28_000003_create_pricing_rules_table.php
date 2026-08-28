<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickle_pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. "Peak Evening Hours", "Weekend Special"
            $table->time('start_time'); // e.g. '18:00:00'
            $table->time('end_time'); // e.g. '22:00:00'
            $table->string('type')->default('multiplier'); // 'multiplier' or 'flat'
            $table->decimal('rate_adjustment', 8, 2)->default(1.20); // e.g. 1.20 for +20%, or 50.00 for flat +50 PHP
            $table->json('days_of_week'); // e.g. ["monday", "tuesday", ...]
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_rules');
    }
};
