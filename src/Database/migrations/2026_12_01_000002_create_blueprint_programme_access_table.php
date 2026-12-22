<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who manages a programme and who may look in, named as SeAT accounts or SeAT
 * roles. It adds to the global permissions and never takes from them.
 */
class CreateBlueprintProgrammeAccessTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_programme_access')) {
            return;
        }

        Schema::create('blueprint_programme_access', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('programme_id');
            $table->string('access', 16);       // manager | viewer
            $table->string('subject_type', 16); // user | role
            $table->unsignedBigInteger('subject_id');
            $table->timestamps();

            $table->unique(['programme_id', 'access', 'subject_type', 'subject_id'], 'blueprint_programme_access_unique');
            $table->index(['subject_type', 'subject_id'], 'blueprint_programme_access_subject');
        });
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_programme_access');
    }
}
