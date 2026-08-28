<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pickle_bookings', function (Blueprint $table) {
            $table->string('proof_of_payment_path')->nullable()->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('pickle_bookings', function (Blueprint $table) {
            $table->dropColumn('proof_of_payment_path');
        });
    }
};
