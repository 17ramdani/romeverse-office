<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2: perintah punya "proyek" (folder + preview) dan tugas punya brief detail dari Peter.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commands', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('title');            // 7-web-keuangan → nama folder & URL preview
            $table->string('project_type', 16)->nullable()->after('slug'); // static | php
            $table->string('preview_url')->nullable()->after('project_type');
            $table->unsignedTinyInteger('fix_rounds')->default(0)->after('preview_url'); // putaran perbaikan setelah tes Natt gagal
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->text('brief')->nullable()->after('title'); // instruksi detail dari rencana Peter
        });
    }

    public function down(): void
    {
        Schema::table('commands', fn (Blueprint $t) => $t->dropColumn(['slug', 'project_type', 'preview_url', 'fix_rounds']));
        Schema::table('tasks', fn (Blueprint $t) => $t->dropColumn('brief'));
    }
};
