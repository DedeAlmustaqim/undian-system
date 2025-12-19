<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema:: create('winners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->onDelete('cascade');
            $table->foreignId('participant_id')->constrained()->onDelete('cascade');
            $table->foreignId('prize_category_id')->constrained()->onDelete('cascade');
            $table->integer('position')->default(1);
            $table->timestamp('won_at')->useCurrent();
            $table->boolean('is_claimed')->default(false);
            $table->timestamp('claimed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['participant_id', 'prize_category_id']);
            $table->index(['event_id', 'prize_category_id']);
        });
    }

    public function down(): void
    {
        Schema:: dropIfExists('winners');
    }
};