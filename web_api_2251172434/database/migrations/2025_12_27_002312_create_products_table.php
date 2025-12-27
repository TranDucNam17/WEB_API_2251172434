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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Not Null
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2); // Not Null
            $table->enum('category', ['Electronics', 'Clothing', 'Food', 'Books', 'Toys']);
            $table->string('brand')->nullable();
            $table->integer('stock')->default(0);
            $table->string('image_url')->nullable();    
            $table->decimal('rating', 3, 1)->default(0.0);      
            $table->integer('review_count')->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index('category');
            $table->index('is_available');
            $table->index('price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
