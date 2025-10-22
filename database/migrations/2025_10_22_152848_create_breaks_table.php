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
        Schema::create('breaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('time_entry_id')->constrained()->onDelete('cascade');
            $table->time('break_start');
            $table->time('break_end')->nullable();
            $table->integer('duration_minutes')->default(0); // calculado automáticamente
            $table->enum('type', ['meal', 'rest', 'personal', 'other'])->default('rest');
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Índice para búsquedas por time_entry
            $table->index('time_entry_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('breaks');
    }
};
