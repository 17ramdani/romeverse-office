<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Opsi B: hasil kerja tiap perintah di-push ke repo GitHub sendiri. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commands', function (Blueprint $table) {
            $table->string('repo_url')->nullable()->after('preview_url');
        });
    }

    public function down(): void
    {
        Schema::table('commands', fn (Blueprint $t) => $t->dropColumn('repo_url'));
    }
};
