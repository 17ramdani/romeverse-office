<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('hex', 7);
            $table->string('usage')->nullable();
            $table->decimal('roughness', 3, 2)->default(0.8);
            $table->decimal('metalness', 3, 2)->default(0);
            $table->decimal('opacity', 3, 2)->default(1);
            $table->boolean('is_palette')->default(false);
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('code', 2)->nullable();
            $table->string('name');
            $table->string('theme')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('floor_material_id')->nullable()->constrained('materials')->nullOnDelete();
            $table->decimal('x', 6, 2);
            $table->decimal('z', 6, 2);
            $table->decimal('width', 6, 2);
            $table->decimal('depth', 6, 2);
            $table->json('spots');
            $table->json('door')->nullable(); // titik pintu ke koridor [x, z]
            $table->timestamps();
        });

        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('role');
            $table->string('short_role')->nullable();
            $table->string('gender')->nullable();
            $table->string('color', 7);
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('pos_x', 6, 2)->default(0);
            $table->decimal('pos_z', 6, 2)->default(0);
            $table->string('status')->default('idle');
            $table->string('task')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('agent_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status');
            $table->string('task')->nullable();
            $table->string('source')->default('web'); // web | api | cli
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_activities');
        Schema::dropIfExists('agents');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('materials');
    }
};
