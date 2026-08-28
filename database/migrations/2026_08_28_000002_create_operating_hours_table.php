<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickle_operating_hours', function (Blueprint $table) {
            $table->id();
            $table->string('day_of_week'); // 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'
            $table->time('opening_time')->default('06:00:00');
            $table->time('closing_time')->default('24:00:00');
            $table->boolean('is_closed')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operating_hours');
    }
};
