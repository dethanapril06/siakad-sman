<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catatan_wali_kelas', function (Blueprint $table) {
            $table->unsignedSmallInteger('sakit_override')->nullable()->after('status_kenaikan');
            $table->unsignedSmallInteger('izin_override')->nullable()->after('sakit_override');
            $table->unsignedSmallInteger('alpa_override')->nullable()->after('izin_override');
        });

        Schema::table('mata_pelajarans', function (Blueprint $table) {
            $table->unsignedSmallInteger('urutan')->default(99)->after('kelompok');
        });

        $urutanResmi = [
            'PAI' => 1,
            'PPKN' => 2,
            'BIN' => 3,
            'MTK' => 4,
            'SEJ' => 5,
            'BIG' => 6,
            'SNB' => 7,
            'PJK' => 8,
            'PKR' => 9,
            'INF' => 10,
            'BIO' => 11,
            'FIS' => 12,
            'KIM' => 13,
            'EKO' => 14,
            'GEO' => 15,
            'SOS' => 16,
        ];

        foreach ($urutanResmi as $kode => $urutan) {
            DB::table('mata_pelajarans')
                ->where('kode', $kode)
                ->update(['urutan' => $urutan]);
        }
    }

    public function down(): void
    {
        Schema::table('catatan_wali_kelas', function (Blueprint $table) {
            $table->dropColumn(['sakit_override', 'izin_override', 'alpa_override']);
        });

        Schema::table('mata_pelajarans', function (Blueprint $table) {
            $table->dropColumn('urutan');
        });
    }
};
