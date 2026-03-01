<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('data_lineage', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('source_dataset_id');
            $table->unsignedBigInteger('target_dataset_id');
            $table->string('lineage_type')->default('extraction'); // extraction, join, transformation
            $table->json('column_mapping')->nullable(); // Maps source columns to target columns
            $table->json('transformation_logic')->nullable(); // Stores join conditions, filters, etc.
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            
            $table->foreign('source_dataset_id')->references('id')->on('data_detail')->onDelete('cascade');
            $table->foreign('target_dataset_id')->references('id')->on('data_detail')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            
            $table->index(['source_dataset_id', 'target_dataset_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('data_lineage');
    }
};