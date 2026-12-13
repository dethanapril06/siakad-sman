<?php

namespace Database\Seeders;

use App\Models\MataPelajaran;
use Illuminate\Database\Seeder;

class MataPelajaranSeeder extends Seeder
{
    public function run(): void
    {
        $mataPelajarans = [
            // Kelompok Wajib (Umum)
            ['kode' => 'PAI', 'nama' => 'Pendidikan Agama & Budi Pekerti', 'kelompok' => 'wajib', 'urutan' => 1],
            ['kode' => 'PPKN', 'nama' => 'Pendidikan Pancasila & Kewarganegaraan', 'kelompok' => 'wajib', 'urutan' => 2],
            ['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'kelompok' => 'wajib', 'urutan' => 3],
            ['kode' => 'MTK', 'nama' => 'Matematika (Wajib)', 'kelompok' => 'wajib', 'urutan' => 4],
            ['kode' => 'SEJ', 'nama' => 'Sejarah Indonesia', 'kelompok' => 'wajib', 'urutan' => 5],
            ['kode' => 'BIG', 'nama' => 'Bahasa Inggris', 'kelompok' => 'wajib', 'urutan' => 6],
            ['kode' => 'SNB', 'nama' => 'Seni Budaya', 'kelompok' => 'wajib', 'urutan' => 7],
            ['kode' => 'PJK', 'nama' => 'Pendidikan Jasmani, Olahraga & Kesehatan', 'kelompok' => 'wajib', 'urutan' => 8],
            ['kode' => 'PKR', 'nama' => 'Prakarya dan Kewirausahaan', 'kelompok' => 'wajib', 'urutan' => 9],
            ['kode' => 'INF', 'nama' => 'Informatika', 'kelompok' => 'wajib', 'urutan' => 10],

            // Kelompok Peminatan MIPA (IPA)
            ['kode' => 'BIO', 'nama' => 'Biologi', 'kelompok' => 'peminatan', 'urutan' => 11],
            ['kode' => 'FIS', 'nama' => 'Fisika', 'kelompok' => 'peminatan', 'urutan' => 12],
            ['kode' => 'KIM', 'nama' => 'Kimia', 'kelompok' => 'peminatan', 'urutan' => 13],

            // Kelompok Peminatan IPS
            ['kode' => 'EKO', 'nama' => 'Ekonomi', 'kelompok' => 'peminatan', 'urutan' => 14],
            ['kode' => 'GEO', 'nama' => 'Geografi', 'kelompok' => 'peminatan', 'urutan' => 15],
            ['kode' => 'SOS', 'nama' => 'Sosiologi', 'kelompok' => 'peminatan', 'urutan' => 16],
        ];

        foreach ($mataPelajarans as $mataPelajaran) {
            MataPelajaran::updateOrCreate(
                [
                    'kode' => $mataPelajaran['kode'],
                ],
                [
                    'nama' => $mataPelajaran['nama'],
                    'kelompok' => $mataPelajaran['kelompok'],
                    'urutan' => $mataPelajaran['urutan'],
                    'is_active' => true,
                ]
            );
        }
    }
}