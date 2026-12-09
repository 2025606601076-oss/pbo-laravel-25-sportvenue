<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('booking_code', 40)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('court_id')->constrained()->restrictOnDelete();
            $table->foreignId('membership_id')->nullable()->constrained()->nullOnDelete();
            $table->date('booking_date');
            $table->unsignedTinyInteger('start_hour');
            $table->unsignedTinyInteger('end_hour');
            $table->unsignedTinyInteger('duration_hours');
            $table->unsignedTinyInteger('day_hours')->default(0);
            $table->unsignedTinyInteger('night_hours')->default(0);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('member_discount', 12, 2)->default(0);
            $table->decimal('total_price', 12, 2);
            $table->decimal('min_dp_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->enum('payment_status', ['unpaid', 'dp_paid', 'paid_full'])->default('unpaid');
            $table->enum('booking_status', ['pending', 'confirmed', 'completed', 'cancelled'])
                ->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['court_id', 'booking_date', 'booking_status']);
            $table->index(['user_id', 'booking_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
