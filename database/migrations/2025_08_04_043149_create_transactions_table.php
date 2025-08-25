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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice')->unique();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->unsignedBigInteger('member_id')->nullable();
            $table->decimal('total_amount', 15, 2);
            $table->decimal('bonus_amount', 15, 2);
            $table->enum('status', ['Pending', 'Paid', 'Shipped', 'Completed', 'Cancelled'])->default('Pending');
            $table->string('payment_method');
            $table->timestamps();
            $table->foreign('member_id')->references('id')->on('memberships')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
