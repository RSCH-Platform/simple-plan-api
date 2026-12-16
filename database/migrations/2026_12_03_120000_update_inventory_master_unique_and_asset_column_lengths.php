<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('asset_classifications', 'asset_classifications_name_unique')) {
            Schema::table('asset_classifications', function (Blueprint $table): void {
                $table->unique('name', 'asset_classifications_name_unique');
            });
        }

        if (! Schema::hasIndex('asset_locations', 'asset_locations_name_unique')) {
            Schema::table('asset_locations', function (Blueprint $table): void {
                $table->unique('name', 'asset_locations_name_unique');
            });
        }

        Schema::table('assets', function (Blueprint $table): void {
            $table->string('brand', 255)->nullable()->change();
            $table->string('model_specification', 255)->nullable()->change();
            $table->string('location_detail', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table): void {
            $table->string('brand', 100)->nullable()->change();
            $table->string('model_specification', 100)->nullable()->change();
            $table->string('location_detail', 100)->nullable()->change();
        });

        if (Schema::hasIndex('asset_locations', 'asset_locations_name_unique')) {
            Schema::table('asset_locations', function (Blueprint $table): void {
                $table->dropUnique('asset_locations_name_unique');
            });
        }

        if (Schema::hasIndex('asset_classifications', 'asset_classifications_name_unique')) {
            Schema::table('asset_classifications', function (Blueprint $table): void {
                $table->dropUnique('asset_classifications_name_unique');
            });
        }
    }
};
