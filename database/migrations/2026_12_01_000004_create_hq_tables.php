<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel HQ (hq.romeverse.space):
 *   commands   perintah dari Rome
 *   plans      rencana Peter untuk sebuah perintah (bisa direvisi)
 *   tasks      langkah kerja per agent hasil rencana yang disetujui
 *   task_logs  log langkah demi langkah sebuah tugas
 *   feed_events aktivitas untuk feed & riwayat
 *   reports    laporan harian / per proyek
 *   settings   pengaturan kunci-nilai (Telegram, kuota)
 *   api_tokens token API tambahan (runner, CLI)
 *   token_usages pemakaian token Claude per agent
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commands', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            // draft | waiting | working | qa | done | rejected | stopped
            $table->string('status')->default('draft')->index();
            $table->string('source')->default('web');
            $table->text('feedback')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('command_id')->constrained()->cascadeOnDelete();
            $table->text('summary');
            $table->json('features')->nullable();
            $table->json('steps');
            $table->string('estimate')->nullable();          // mis. "±2 sesi 5 jam"
            $table->unsignedInteger('estimate_tokens')->nullable();
            // pending | approved | rejected | revise
            $table->string('status')->default('pending');
            $table->text('feedback')->nullable();
            $table->timestamps();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('command_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(1);
            $table->string('title');
            $table->string('task_type');
            $table->unsignedSmallInteger('estimate_minutes')->nullable();
            // queued | running | quota_wait | qa | done | failed | stopped
            $table->string('status')->default('queued')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('resume_at')->nullable();
            $table->string('result_url')->nullable();
            $table->json('files')->nullable();   // [{path, add, del}]
            $table->json('tests')->nullable();   // {passed, failed, failures: []}
            $table->text('summary')->nullable();
            $table->unsignedInteger('tokens_in')->default(0);
            $table->unsignedInteger('tokens_out')->default(0);
            $table->timestamps();
        });

        Schema::create('task_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16)->default('info'); // think|read|write|run|ok|fail|info
            $table->text('message');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('feed_events', function (Blueprint $table) {
            $table->id();
            $table->string('actor', 32);              // slug agent atau "rome"
            $table->string('message');
            $table->string('room')->nullable();
            $table->string('source', 16)->default('web'); // web|api|cli|telegram|system
            $table->foreignId('command_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('type', 16);               // daily | project
            $table->date('date')->index();
            $table->foreignId('command_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('body');
            $table->json('stats')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('token_hash', 64)->unique();
            $table->string('last4', 4);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('token_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('tokens_in')->default(0);
            $table->unsignedInteger('tokens_out')->default(0);
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        foreach (['token_usages', 'api_tokens', 'settings', 'reports', 'feed_events', 'task_logs', 'tasks', 'plans', 'commands'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
