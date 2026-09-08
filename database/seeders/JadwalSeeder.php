<?php

namespace Database\Seeders;

use App\Models\Jadwal;
use App\Models\KelasAkademik;
use App\Models\Mengajar;
use App\Models\Ruangan;
use Illuminate\Database\Seeder;

class JadwalSeeder extends Seeder
{
    public function run(): void
    {
        $ruangans = Ruangan::all()->keyBy('kode');
        $ruanganList = Ruangan::where('jenis', 'kelas')->get()->values();

        // 21 Slot waktu dalam 1 minggu (Senin - Sabtu)
        $timeSlots = [
            ['hari' => 'senin',  'jam_mulai' => '07:30', 'jam_selesai' => '09:00'],
            ['hari' => 'senin',  'jam_mulai' => '09:15', 'jam_selesai' => '10:45'],
            ['hari' => 'senin',  'jam_mulai' => '11:00', 'jam_selesai' => '12:30'],
            ['hari' => 'senin',  'jam_mulai' => '13:00', 'jam_selesai' => '14:30'],

            ['hari' => 'selasa', 'jam_mulai' => '07:30', 'jam_selesai' => '09:00'],
            ['hari' => 'selasa', 'jam_mulai' => '09:15', 'jam_selesai' => '10:45'],
            ['hari' => 'selasa', 'jam_mulai' => '11:00', 'jam_selesai' => '12:30'],
            ['hari' => 'selasa', 'jam_mulai' => '13:00', 'jam_selesai' => '14:30'],

            ['hari' => 'rabu',   'jam_mulai' => '07:30', 'jam_selesai' => '09:00'],
            ['hari' => 'rabu',   'jam_mulai' => '09:15', 'jam_selesai' => '10:45'],
            ['hari' => 'rabu',   'jam_mulai' => '11:00', 'jam_selesai' => '12:30'],
            ['hari' => 'rabu',   'jam_mulai' => '13:00', 'jam_selesai' => '14:30'],

            ['hari' => 'kamis',  'jam_mulai' => '07:30', 'jam_selesai' => '09:00'],
            ['hari' => 'kamis',  'jam_mulai' => '09:15', 'jam_selesai' => '10:45'],
            ['hari' => 'kamis',  'jam_mulai' => '11:00', 'jam_selesai' => '12:30'],
            ['hari' => 'kamis',  'jam_mulai' => '13:00', 'jam_selesai' => '14:30'],

            ['hari' => 'jumat',  'jam_mulai' => '07:30', 'jam_selesai' => '09:00'],
            ['hari' => 'jumat',  'jam_mulai' => '09:15', 'jam_selesai' => '10:45'],

            ['hari' => 'sabtu',  'jam_mulai' => '07:30', 'jam_selesai' => '09:00'],
            ['hari' => 'sabtu',  'jam_mulai' => '09:15', 'jam_selesai' => '10:45'],
            ['hari' => 'sabtu',  'jam_mulai' => '11:00', 'jam_selesai' => '12:30'],
        ];

        // Tentukan homeroom tetap per kelas akademik
        $kelasRuangan = [];
        $counter = 0;
        foreach (KelasAkademik::all() as $ka) {
            $kelasRuangan[$ka->id] = $ruanganList->get($counter % $ruanganList->count()) ?? $ruangans->first();
            $counter++;
        }

        $mengajars = Mengajar::with(['mataPelajaran', 'kelasAkademik', 'guru'])
            ->get();

        // Urutkan pengajar dari guru yang memiliki kelas terbanyak agar mendapat slot terlebih dahulu
        $sortedMengajars = $mengajars->groupBy('guru_id')
            ->sortByDesc(fn ($g) => $g->count())
            ->flatten();

        // Matriks keterisian slot: [id][slot_idx] = true
        $guruOccupied = [];
        $kelasOccupied = [];
        $ruanganOccupied = [];

        // Hapus data jadwal lama yang bentrok terlebih dahulu sebelum diisi jadwal bersih
        Jadwal::query()->delete();

        foreach ($sortedMengajars as $m) {
            $guruId = $m->guru_id;
            $kelasId = $m->kelas_akademik_id;
            $mapelKode = $m->mataPelajaran->kode;

            // Tentukan ruangan: jika mapel lab gunakan lab, selain itu homeroom kelas
            $homeRoom = $kelasRuangan[$kelasId];
            $assignedRoom = match ($mapelKode) {
                'INF' => $ruangans->get('LAB-KOM') ?? $homeRoom,
                'FIS' => $ruangans->get('LAB-FIS') ?? $homeRoom,
                'BIO' => $ruangans->get('LAB-BIO') ?? $homeRoom,
                'KIM' => $ruangans->get('LAB-KIM') ?? $homeRoom,
                default => $homeRoom,
            };
            $roomId = $assignedRoom->id;

            // Cari slot waktu pertama yang bebas untuk guru, kelas, dan ruangan
            $chosenSlot = null;
            foreach ($timeSlots as $sIdx => $slot) {
                if (!empty($guruOccupied[$guruId][$sIdx])) continue;
                if (!empty($kelasOccupied[$kelasId][$sIdx])) continue;
                if (!empty($ruanganOccupied[$roomId][$sIdx])) continue;

                $chosenSlot = $sIdx;
                break;
            }

            if ($chosenSlot !== null) {
                $guruOccupied[$guruId][$chosenSlot] = true;
                $kelasOccupied[$kelasId][$chosenSlot] = true;
                $ruanganOccupied[$roomId][$chosenSlot] = true;

                $slotData = $timeSlots[$chosenSlot];

                Jadwal::create([
                    'mengajar_id' => $m->id,
                    'ruangan_id' => $roomId,
                    'hari' => $slotData['hari'],
                    'jam_mulai' => $slotData['jam_mulai'],
                    'jam_selesai' => $slotData['jam_selesai'],
                ]);
            }
        }
    }
}