<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('column_details', function (Blueprint $table) {
            $table->id();
            // Use unsignedBigInteger instead of foreignId to avoid conflict
            $table->unsignedBigInteger('data_detail_id');
            $table->integer('col_num');
            $table->string('col_name');
            $table->text('col_description')->nullable();
            $table->string('col_data_type');
            $table->string('col_restriction')->default('Visible');
            $table->timestamps();

            // Add a unique constraint
            $table->unique(['data_detail_id', 'col_num']);
            
            // Add foreign key constraint here only once
            $table->foreign('data_detail_id')
                ->references('id')
                ->on('data_detail')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('column_details');
    }
};