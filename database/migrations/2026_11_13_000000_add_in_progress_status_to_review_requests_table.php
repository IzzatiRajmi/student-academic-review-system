<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Iteration 2 (SARS-51): add the "In Progress" status.
     * Flow: Pending -> In Progress -> Approved / Rejected
     */
    public function up(): void
    {
        Schema::table('review_requests', function (Blueprint $table) {
            $table->enum('status', ['Pending', 'In Progress', 'Approved', 'Rejected'])
                ->default('Pending')->change();
        });
    }

    public function down(): void
    {
        Schema::table('review_requests', function (Blueprint $table) {
            $table->enum('status', ['Pending', 'Approved', 'Rejected'])
                ->default('Pending')->change();
        });
    }
};
