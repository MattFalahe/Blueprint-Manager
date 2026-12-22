<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How a corporation runs its library: who contracts the copies, how long a
 * basket holds them and how prices are worked out. A corporation without a row
 * still takes requests, only without prices or contract checks.
 */
class CreateBlueprintProgrammesTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_programmes')) {
            return;
        }

        Schema::create('blueprint_programmes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('corporation_id')->unique();
            $table->boolean('enabled')->default(true);

            // corporation: any director, on the corporation's behalf.
            // character: only the one named here.
            $table->string('contract_issuer', 16)->default('corporation');
            $table->unsignedBigInteger('issuer_character_id')->nullable();

            // What members can order copies of: none, shown (blueprints the
            // library shows) or all (every original the corporation owns).
            $table->string('order_scope', 16)->default('shown');

            $table->unsignedInteger('hold_minutes')->default(30);
            $table->unsignedInteger('price_step')->default(1000);
            // Percent of the full price at ME 0 or TE 0, the start of the line
            // the level multipliers are filled from.
            $table->decimal('cheapest_percent', 5, 2)->default(50);

            // Market groups the missing originals are looked for in. Null is
            // every Tech I blueprint.
            $table->json('baseline_groups')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_programmes');
    }
}
