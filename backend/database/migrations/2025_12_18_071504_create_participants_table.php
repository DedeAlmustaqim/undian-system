<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('coupon_code');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('company')->nullable();
            $table->boolean('is_eligible')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'coupon_code']);
            $table->index(['event_id', 'is_eligible']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};