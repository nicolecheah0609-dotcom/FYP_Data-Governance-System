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
        Schema::create('data_detail', function (Blueprint $table) {
            $table->id();
            $table->string('data_name');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('data_description')->nullable();
            $table->string('data_owner')->nullable();
            $table->string('data_subject_matter_expert')->nullable();
            $table->string('data_file')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_detail');
    }
};
