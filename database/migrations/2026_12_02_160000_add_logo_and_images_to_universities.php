<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Universities get a logo (posts.logo, shown next to the name on the website)
     * and any number of extra photos (post_images). posts.image stays the cover photo.
     */
    public function up()
    {
        if (Schema::hasTable('posts') && !Schema::hasColumn('posts', 'logo')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->string('logo', 255)->nullable()->after('image');
            });
        }

        if (!Schema::hasTable('post_images')) {
            Schema::create('post_images', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('post_id')->index();
                $table->string('path', 255);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('post_images');

        if (Schema::hasColumn('posts', 'logo')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->dropColumn('logo');
            });
        }
    }
};
