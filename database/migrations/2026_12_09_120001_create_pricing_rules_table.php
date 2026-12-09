<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_rules', function (Blueprint $table): void {
            $table->id();
            $table->enum('court_type', ['futsal', 'badminton', 'padel'])->unique();
            $table->unsignedTinyInteger('night_start_hour')->default(17);
            $table->decimal('weekend_surcharge_percent', 5, 2)->default(0);
            $table->decimal('min_dp_percent', 5, 2)->default(50);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_rules');
    }
};
