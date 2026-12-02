<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The corners of a theme ('rounded' or 'square', the same in both modes), and
 * the built-in Clássico: Grafite's colours with square corners. Like Grafite,
 * it is a row so lists and choices point at an id, and its colours come from
 * the plugin code.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grafite_themes', function (Blueprint $table): void {
            $table->string('corners', 8)->default('rounded')->after('built_in');
        });

        DB::table('grafite_themes')->insert([
            'name' => 'Clássico',
            'built_in' => true,
            'corners' => 'square',
            'status' => 'published',
            'in_appearance' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('grafite_themes')->where('built_in', true)->where('corners', 'square')->delete();

        Schema::table('grafite_themes', function (Blueprint $table): void {
            $table->dropColumn('corners');
        });
    }
};
