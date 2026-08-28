<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickle_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code')->unique(); // e.g. "LYR-948210"
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('customer_phone');
            $table->decimal('total_amount', 10, 2)->default(0.00);
            $table->decimal('subtotal_amount', 10, 2)->default(0.00);
            $table->decimal('discount_or_surcharge', 10, 2)->default(0.00);
            $table->string('payment_method')->default('gcash'); // 'gcash', 'maya', 'bank_transfer', 'cash'
            $table->string('payment_status')->default('unpaid'); // 'unpaid', 'paid', 'refunded'
            $table->string('status')->default('pending'); // 'pending', 'confirmed', 'cancelled', 'completed'
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('pickle_booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('pickle_bookings')->cascadeOnDelete();
            $table->foreignId('court_id')->constrained('pickle_courts')->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('slot_type')->default('regular'); // 'regular', 'open_play', 'blocked'
            $table->decimal('price', 10, 2)->default(0.00);
            $table->timestamps();

            $table->index(['court_id', 'date', 'start_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickle_booking_slots');
        Schema::dropIfExists('pickle_bookings');
    }
};
