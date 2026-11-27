<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // enquirer (null for guest enquiries)
            $table->string('name', 120);
            $table->string('mobile', 20);
            $table->string('email', 120)->nullable();
            $table->text('message')->nullable();
            $table->string('preferred_time', 80)->nullable();
            $table->enum('status', ['new', 'contacted', 'closed', 'spam'])->default('new')->index();
            $table->timestamps();
            $table->index(['property_id', 'status']);
        });

        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // requester
            $table->date('visit_date');
            $table->enum('slot', ['morning', 'afternoon', 'evening']);
            $table->text('message')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'rescheduled', 'declined', 'completed', 'cancelled'])
                ->default('pending')->index();
            $table->text('reason')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['property_id', 'status']);
        });

        Schema::create('saved_properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'property_id']);
        });

        Schema::create('property_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('session_hash', 64);
            $table->date('viewed_on');
            $table->timestamps();
            $table->unique(['property_id', 'session_hash', 'viewed_on']);
        });

        Schema::create('moderation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 30); // submitted|approved|rejected|changes_requested|resubmitted|status_changed
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 50);
            $table->text('details')->nullable();
            $table->enum('status', ['open', 'actioned', 'dismissed'])->default('open')->index();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
        Schema::dropIfExists('moderation_logs');
        Schema::dropIfExists('property_views');
        Schema::dropIfExists('saved_properties');
        Schema::dropIfExists('site_visits');
        Schema::dropIfExists('enquiries');
    }
};
