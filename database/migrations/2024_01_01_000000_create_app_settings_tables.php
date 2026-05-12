<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dev_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->default('default');
            $table->string('type')->default('text');
            $table->json('meta')->nullable();
            $table->boolean('is_translatable')->default(false);
            $table->boolean('is_custom')->default(false);
            $table->boolean('is_protected')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['group', 'sort_order']);
        });

        Schema::create('dev_setting_sections', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('icon')->default('heroicon-o-cog-6-tooth');
            $table->integer('columns')->default(2);
            $table->boolean('is_custom')->default(false);
            $table->boolean('is_protected')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dev_settings');
        Schema::dropIfExists('dev_setting_sections');
    }
};
