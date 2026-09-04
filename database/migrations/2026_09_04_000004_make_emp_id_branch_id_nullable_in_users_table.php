<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'emp_id')) {
                $table->unsignedBigInteger('emp_id')->nullable()->change();
            }
            if (Schema::hasColumn('users', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        // Keep nullable for safety
    }
};
