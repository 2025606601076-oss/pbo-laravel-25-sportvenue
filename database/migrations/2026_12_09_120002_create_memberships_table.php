<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('court_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('plan_name', ['Silver', 'Gold', 'Platinum']);
            $table->decimal('discount_percent', 5, 2);
            $table->string('routine_day', 30);
            $table->unsignedTinyInteger('routine_start_hour');
            $table->unsignedTinyInteger('routine_duration_hours');
            $table->unsignedSmallInteger('monthly_quota_hours');
            $table->unsignedSmallInteger('used_hours')->default(0);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->enum('status', ['active', 'expired', 'suspended'])->default('active')->index();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
