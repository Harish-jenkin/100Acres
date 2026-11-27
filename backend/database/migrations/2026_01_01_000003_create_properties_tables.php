<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('public_ref', 20)->unique(); // e.g. PA100234
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // poster
            $table->foreignId('property_category_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('city_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('locality_id')->nullable()->constrained()->restrictOnDelete();

            // Intent & identity
            $table->enum('transaction_type', ['sell', 'rent', 'pg']);
            $table->enum('listing_type', ['buy', 'rent', 'pg', 'commercial'])->index(); // derived, indexed
            $table->string('title', 180)->nullable();
            $table->string('slug', 200)->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('project_name', 150)->nullable();
            $table->char('pincode', 6)->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('address', 255)->nullable();

            // Specifications (nullable; category-dependent usage)
            $table->unsignedTinyInteger('bhk')->nullable()->index();
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->unsignedTinyInteger('balconies')->nullable();
            $table->decimal('area_value', 12, 2)->nullable();
            $table->enum('area_unit', ['sqft', 'sqyd', 'acre'])->nullable();
            $table->decimal('plot_area_value', 12, 2)->nullable();
            $table->unsignedTinyInteger('floor_no')->nullable();
            $table->unsignedTinyInteger('total_floors')->nullable();
            $table->enum('furnishing', ['unfurnished', 'semi_furnished', 'fully_furnished'])->nullable();
            $table->enum('age_band', ['new', '0_1', '1_5', '5_10', '10_plus'])->nullable();
            $table->enum('facing', ['north', 'south', 'east', 'west', 'north_east', 'north_west', 'south_east', 'south_west'])->nullable();
            $table->enum('ownership_type', ['freehold', 'leasehold', 'cooperative_society', 'power_of_attorney'])->nullable();
            $table->unsignedTinyInteger('covered_parking')->default(0);
            $table->unsignedTinyInteger('open_parking')->default(0);
            $table->unsignedSmallInteger('cabins')->nullable();
            $table->unsignedTinyInteger('washrooms')->nullable();
            $table->unsignedSmallInteger('power_backup_kva')->nullable();
            $table->boolean('boundary_wall')->default(false);
            $table->boolean('gated')->default(false);
            $table->boolean('meals_included')->default(false);
            $table->enum('sharing_type', ['single', 'double', 'triple', 'multi'])->nullable();
            $table->enum('gender_restriction', ['male', 'female', 'any'])->nullable();
            $table->enum('construction_status', ['new', 'resale', 'under_construction'])->nullable();

            // Pricing
            $table->decimal('price', 14, 2)->nullable(); // absolute INR (sale or monthly rent)
            $table->enum('rent_period', ['monthly', 'quarterly', 'yearly'])->nullable();
            $table->boolean('price_negotiable')->default(false);
            $table->decimal('security_deposit', 14, 2)->nullable();
            $table->decimal('maintenance_charges', 10, 2)->nullable();
            $table->decimal('booking_amount', 14, 2)->nullable();

            // Workflow state
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected', 'changes_requested', 'sold', 'rented', 'inactive'])
                ->default('draft')->index();
            $table->text('rejection_reason')->nullable();
            $table->string('reason_code', 50)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->date('expires_at')->nullable();

            // Advertiser contact on the listing
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_mobile', 20)->nullable();
            $table->string('contact_alt_mobile', 20)->nullable();
            $table->string('contact_email', 120)->nullable();
            $table->string('best_time_to_call', 80)->nullable();
            $table->boolean('hide_contact')->default(false);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'listing_type', 'city_id']);
            $table->index(['property_category_id', 'price']);
            $table->index('locality_id');
            $table->fullText(['title', 'description', 'project_name']);
        });

        Schema::create('property_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['image', 'video'])->default('image');
            $table->string('disk_path'); // relative to public disk
            $table->string('original_name', 255)->nullable();
            $table->string('mime', 80)->nullable();
            $table->unsignedInteger('size_kb')->default(0);
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_cover')->default(false);
            $table->string('alt_text', 255)->nullable();
            $table->timestamps();
            $table->index(['property_id', 'sort_order']);
        });

        Schema::create('property_amenity_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('amenity_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['property_id', 'amenity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_amenity_values');
        Schema::dropIfExists('property_media');
        Schema::dropIfExists('properties');
    }
};
