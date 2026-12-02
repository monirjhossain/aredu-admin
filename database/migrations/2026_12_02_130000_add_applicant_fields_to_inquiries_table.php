<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddApplicantFieldsToInquiriesTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('inquiries')) {
            return;
        }

        Schema::table('inquiries', function (Blueprint $table) {
            if (!Schema::hasColumn('inquiries', 'gender')) {
                $table->string('gender', 20)->nullable();
            }
            if (!Schema::hasColumn('inquiries', 'birth_date')) {
                $table->date('birth_date')->nullable();
            }
            if (!Schema::hasColumn('inquiries', 'passport_no')) {
                $table->string('passport_no', 60)->nullable();
            }
            if (!Schema::hasColumn('inquiries', 'additional_note')) {
                $table->text('additional_note')->nullable();
            }
        });
    }

    public function down()
    {
        if (!Schema::hasTable('inquiries')) {
            return;
        }

        Schema::table('inquiries', function (Blueprint $table) {
            foreach (['gender', 'birth_date', 'passport_no', 'additional_note'] as $column) {
                if (Schema::hasColumn('inquiries', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
}
