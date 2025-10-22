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
        Schema::create('time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->time('clock_in');
            $table->time('clock_out')->nullable();
            $table->integer('total_worked_minutes')->default(0); // calculado automáticamente
            $table->enum('type', ['regular', 'overtime', 'remote', 'on_site'])->default('regular');
            $table->enum('status', ['active', 'completed', 'approved', 'rejected'])->default('active');
            $table->text('notes')->nullable();
            $table->string('location')->nullable(); // GPS opcional
            $table->string('ip_address')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            
            // Índices para búsquedas rápidas
            $table->index(['user_id', 'date']);
            $table->index(['company_id', 'date']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('time_entries');
    }
};
