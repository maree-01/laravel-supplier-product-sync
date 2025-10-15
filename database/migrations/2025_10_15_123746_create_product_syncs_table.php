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
        Schema::create('product_syncs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->onDelete('cascade');
            $table->string('sync_type')->default('api'); // 'api', 'csv'
            $table->string('status')->default('pending'); // 'pending', 'processing', 'completed', 'failed'
            $table->integer('total_records')->default(0);
            $table->integer('processed_records')->default(0);
            $table->integer('created_products')->default(0);
            $table->integer('updated_products')->default(0);
            $table->integer('failed_records')->default(0);
            $table->json('error_details')->nullable(); // Store error messages
            $table->string('file_path')->nullable(); // For CSV uploads
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['supplier_id', 'status']);
            $table->index(['created_at', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_syncs');
    }
};
