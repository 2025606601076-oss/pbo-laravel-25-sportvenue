<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->enum('type', ['futsal', 'badminton', 'padel'])->index();
            $table->json('spec_attribute')->nullable();
            $table->decimal('base_day_rate', 12, 2);
            $table->decimal('base_night_rate', 12, 2);
            $table->enum('status', ['active', 'maintenance'])->default('active')->index();
            $table->text('description')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courts');
    }
};
