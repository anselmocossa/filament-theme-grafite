<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Themes edited in Settings > Themes (GrafitePlugin::themes()).
 *
 *  - grafite_themes: one row per theme. The built-in Grafite is a row too
 *    (built_in = true), so lists and choices point at an id, but its colours
 *    always come from the plugin code.
 *  - grafite_panel_themes: the theme each panel opens with, and whether its
 *    people may pick another one in Appearance.
 *  - grafite_user_themes: what a person picked in Appearance, per panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grafite_themes', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60);
            $table->boolean('built_in')->default(false);
            $table->string('status', 16)->default('draft');
            $table->boolean('in_appearance')->default(false);
            $table->json('light')->nullable();
            $table->json('dark')->nullable();
            $table->json('background')->nullable();
            $table->json('logos')->nullable();
            $table->json('panels')->nullable();
            $table->json('draft')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('grafite_panel_themes', function (Blueprint $table): void {
            $table->id();
            $table->string('panel')->unique();
            $table->foreignId('theme_id')->nullable()->constrained('grafite_themes')->nullOnDelete();
            $table->boolean('user_choice')->default(true);
            $table->timestamps();
        });

        Schema::create('grafite_user_themes', function (Blueprint $table): void {
            $table->id();
            $table->string('user_type');
            $table->string('user_id');
            $table->string('panel');
            $table->foreignId('theme_id')->nullable()->constrained('grafite_themes')->nullOnDelete();
            $table->string('mode', 8)->nullable();
            $table->timestamps();
            $table->unique(['user_type', 'user_id', 'panel']);
        });

        DB::table('grafite_themes')->insert([
            'name' => 'Grafite',
            'built_in' => true,
            'status' => 'published',
            'in_appearance' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('grafite_user_themes');
        Schema::dropIfExists('grafite_panel_themes');
        Schema::dropIfExists('grafite_themes');
    }
};
