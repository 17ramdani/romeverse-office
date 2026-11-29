<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            // Job desk: ringkasan, tanggung jawab, jenis tugas yang boleh, larangan, KPI, serah terima.
            $table->json('job')->nullable()->after('appearance');
            // Jenis tugas yang sedang dikerjakan (key dari config/jobdesk.php → task_types).
            $table->string('task_type')->nullable()->after('task');
        });

        Schema::table('agent_activities', function (Blueprint $table) {
            $table->string('task_type')->nullable()->after('task');
        });
    }

    public function down(): void
    {
        Schema::table('agent_activities', function (Blueprint $table) {
            $table->dropColumn('task_type');
        });

        Schema::table('agents', function (Blueprint $table) {
            $table->dropColumn(['job', 'task_type']);
        });
    }
};
