<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('slug', 50)->unique();
            $table->timestamps();
        });

        Schema::create('property_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_group_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('slug', 80)->unique();
            $table->string('icon', 50)->nullable();
            $table->json('spec_field_config')->nullable(); // which spec fields apply
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index('property_group_id');
        });

        Schema::create('amenities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 80)->unique();
            $table->string('group_tag', 20)->default('all'); // residential|commercial|pg|all
            $table->string('icon', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amenities');
        Schema::dropIfExists('property_categories');
        Schema::dropIfExists('property_groups');
    }
};
