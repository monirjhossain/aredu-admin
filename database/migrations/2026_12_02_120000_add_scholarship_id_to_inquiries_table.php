<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddScholarshipIdToInquiriesTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('inquiries') || Schema::hasColumn('inquiries', 'scholarship_id')) {
            return;
        }

        Schema::table('inquiries', function (Blueprint $table) {
            $table->unsignedBigInteger('scholarship_id')->nullable()->after('type');
            $table->index('scholarship_id');
            $table->foreign('scholarship_id')->references('id')->on('posts')->nullOnDelete();
        });
    }

    public function down()
    {
        if (!Schema::hasTable('inquiries') || !Schema::hasColumn('inquiries', 'scholarship_id')) {
            return;
        }

        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropForeign(['scholarship_id']);
            $table->dropIndex(['scholarship_id']);
            $table->dropColumn('scholarship_id');
        });
    }
}
