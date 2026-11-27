<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** All-India expansion: States → Districts → Localities (replaces city-level granularity). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('state_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['state_id', 'slug']);
            $table->index('state_id');
        });

        // localities.cold → district-based (city_id kept for legacy data)
        Schema::table('localities', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable()->after('city_id')->constrained()->nullOnDelete();
            $table->index('district_id');
        });

        // properties carry district for filtering/SEO
        Schema::table('properties', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable()->after('locality_id')->constrained()->nullOnDelete();
            $table->index(['status', 'listing_type', 'district_id']);
        });

        // users may reference a district as their home region
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable()->after('city_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('district_id'));
        Schema::table('properties', function (Blueprint $t) {
            $t->dropForeign(['district_id']);
            $t->dropColumn('district_id');
        });
        Schema::table('localities', function (Blueprint $t) {
            $t->dropForeign(['district_id']);
            $t->dropColumn('district_id');
        });
        Schema::dropIfExists('districts');
    }
};
