<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickle_slot_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('court_id')->nullable()->constrained('pickle_courts')->nullOnDelete(); // null = all courts
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('type')->default('blocked'); // 'open_play', 'maintenance', 'blocked', 'private_event', 'unavailable'
            $table->string('title')->nullable(); // e.g. "Thursday Night Open Play", "Lighting Maintenance"
            $table->text('reason')->nullable();
            $table->decimal('fee_per_person', 8, 2)->nullable(); // for Open Play admission (e.g. 150.00)
            $table->integer('max_participants')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickle_slot_overrides');
    }
};
