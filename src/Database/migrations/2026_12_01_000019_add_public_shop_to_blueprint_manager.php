<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A page anyone can open and order copies from, without a SeAT account.
 *
 * Every shop starts closed with nothing in it. A guest has no account, so
 * their order keeps the name they gave, and 0 where a member's has a user id.
 */
class AddPublicShopToBlueprintManager extends Migration
{
    private const SLUG_INDEX = 'blueprint_programmes_shop_slug_unique';

    public function up()
    {
        if (Schema::hasTable('blueprint_programmes')) {
            Schema::table('blueprint_programmes', function (Blueprint $table) {
                if (!Schema::hasColumn('blueprint_programmes', 'shop_enabled')) {
                    $table->boolean('shop_enabled')->default(false);
                }
                if (!Schema::hasColumn('blueprint_programmes', 'shop_slug')) {
                    $table->string('shop_slug', 40)->nullable()->unique(self::SLUG_INDEX);
                }
                if (!Schema::hasColumn('blueprint_programmes', 'shop_title')) {
                    $table->string('shop_title', 120)->nullable();
                }
                if (!Schema::hasColumn('blueprint_programmes', 'shop_text')) {
                    $table->text('shop_text')->nullable();
                }
                if (!Schema::hasColumn('blueprint_programmes', 'shop_shelves')) {
                    $table->json('shop_shelves')->nullable();
                }
                if (!Schema::hasColumn('blueprint_programmes', 'shop_groups')) {
                    $table->json('shop_groups')->nullable();
                }
            });
        }

        if (Schema::hasTable('blueprint_orders')) {
            Schema::table('blueprint_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('blueprint_orders', 'from_shop')) {
                    $table->boolean('from_shop')->default(false);
                }
                if (!Schema::hasColumn('blueprint_orders', 'guest_name')) {
                    $table->string('guest_name', 100)->nullable();
                }
            });
        }
    }

    public function down()
    {
        foreach (['from_shop', 'guest_name'] as $column) {
            if (Schema::hasColumn('blueprint_orders', $column)) {
                Schema::table('blueprint_orders', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }

        if (Schema::hasColumn('blueprint_programmes', 'shop_slug')) {
            Schema::table('blueprint_programmes', fn (Blueprint $table) => $table->dropUnique(self::SLUG_INDEX));
        }

        foreach (['shop_enabled', 'shop_slug', 'shop_title', 'shop_text', 'shop_shelves', 'shop_groups'] as $column) {
            if (Schema::hasColumn('blueprint_programmes', $column)) {
                Schema::table('blueprint_programmes', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
}
