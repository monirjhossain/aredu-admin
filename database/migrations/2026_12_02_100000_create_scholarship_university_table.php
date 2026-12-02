<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateScholarshipUniversityTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('scholarship_university')) {
            return;
        }

        Schema::create('scholarship_university', function (Blueprint $table) {
            $table->unsignedBigInteger('scholarship_id');
            $table->unsignedBigInteger('university_id');

            $table->primary(['scholarship_id', 'university_id']);
            $table->index('university_id');

            $table->foreign('scholarship_id')->references('id')->on('posts')->onDelete('cascade');
            $table->foreign('university_id')->references('id')->on('posts')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('scholarship_university');
    }
}
