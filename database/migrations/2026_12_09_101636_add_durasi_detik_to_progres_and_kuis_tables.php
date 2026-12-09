<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('progres_membaca') && ! Schema::hasColumn('progres_membaca', 'durasi_detik')) {
            Schema::table('progres_membaca', function (Blueprint $table) {
                $table->unsignedInteger('durasi_detik')->default(0)->after('status_selesai');
            });
        }

        if (Schema::hasTable('mengerjakan_kuis') && ! Schema::hasColumn('mengerjakan_kuis', 'durasi_detik')) {
            Schema::table('mengerjakan_kuis', function (Blueprint $table) {
                $table->unsignedInteger('durasi_detik')->default(0)->after('status_kelulusan');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('progres_membaca') && Schema::hasColumn('progres_membaca', 'durasi_detik')) {
            Schema::table('progres_membaca', function (Blueprint $table) {
                $table->dropColumn('durasi_detik');
            });
        }

        if (Schema::hasTable('mengerjakan_kuis') && Schema::hasColumn('mengerjakan_kuis', 'durasi_detik')) {
            Schema::table('mengerjakan_kuis', function (Blueprint $table) {
                $table->dropColumn('durasi_detik');
            });
        }
    }
};
