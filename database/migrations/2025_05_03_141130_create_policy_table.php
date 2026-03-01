<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('policy_name');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('policy_version');
            $table->string('policy_type');
            $table->string('created_by');
            $table->text('policy_description');
            $table->timestamps();

          
        });
    }

    public function down()
    {
        Schema::dropIfExists('policies');
    }
};