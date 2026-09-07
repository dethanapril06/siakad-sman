<?php

namespace App\Http\Controllers\Master;
use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Kelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KelasController extends Controller
{
    public function index(Request $request): View
    {
        $kelas = Kelas::with('jurusan')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim()->toString();

                $query->where(function ($query) use ($search) {
                    $query->where('nama', 'like', "%{$search}%")
                        ->orWhere('tingkat', 'like', "%{$search}%")
                        ->orWhereHas('jurusan', function ($query) use ($search) {
                            $query->where('kode', 'like', "%{$search}%")
                                ->orWhere('nama', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                $request->filled('jurusan_id'),
                fn ($query) => $query->where(
                    'jurusan_id',
                    $request->integer('jurusan_id')
                )
            )
            ->when(
                $request->filled('tingkat'),
                fn ($query) => $query->where(
                    'tingkat',
                    $request->string('tingkat')->toString()
                )
            )
            ->orderByRaw("
                CASE tingkat
                    WHEN 'X' THEN 1
                    WHEN 'XI' THEN 2
                    WHEN 'XII' THEN 3
                    ELSE 4
                END
            ")
            ->orderBy('nama')
                ->paginate(10)
                ->withQueryString();

        $jurusans = Jurusan::aktif()
            ->orderBy('nama')
            ->get();

        return view(
            'master.kelas.index',
            compact('kelas', 'jurusans')
        );
    }

    public function create(): View
    {
        $jurusans = Jurusan::aktif()
            ->orderBy('nama')
            ->get();

        return view(
            'master.kelas.create',
            compact('jurusans')
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAndNormalizeKelas($request);

        Kelas::create([
            'jurusan_id' => $validated['jurusan_id'],
            'tingkat' => $validated['tingkat'],
            'nama' => $validated['nama'],
            'is_active' => $validated['is_active'],
        ]);

        return redirect()
            ->route($this->routeName('index'))
            ->with('success', 'Data kelas berhasil ditambahkan.');
    }

    public function show(Kelas $kelas): View
    {
        $kelas->load('jurusan');

        return view(
            'master.kelas.show',
            compact('kelas')
        );
    }

    public function edit(Kelas $kelas): View
    {
        $jurusans = Jurusan::aktif()
            ->orderBy('nama')
            ->get();

        return view(
            'master.kelas.edit',
            compact('kelas', 'jurusans')
        );
    }

    public function update(
        Request $request,
        Kelas $kelas
    ): RedirectResponse {
        $validated = $this->validateAndNormalizeKelas($request, $kelas->id);

        $kelas->update([
            'jurusan_id' => $validated['jurusan_id'],
            'tingkat' => $validated['tingkat'],
            'nama' => $validated['nama'],
            'is_active' => $validated['is_active'],
        ]);

        return redirect()
            ->route($this->routeName('index'))
            ->with('success', 'Data kelas berhasil diperbarui.');
    }

    /**
     * Validasi, cegah pendobelan nama kelas, dan normalisasi nomor rombel.
     *
     * @throws ValidationException
     */
    protected function validateAndNormalizeKelas(Request $request, ?int $ignoreId = null): array
    {
        $request->validate([
            'tingkat' => [
                'required',
                Rule::in(['X', 'XI', 'XII']),
            ],
            'jurusan_id' => [
                'nullable',
                'exists:jurusans,id',
            ],
            'nama' => [
                'required',
                'string',
                'max:100',
            ],
            'is_active' => [
                'nullable',
                'boolean',
            ],
        ], [
            'tingkat.required' => 'Tingkat kelas wajib dipilih.',
            'tingkat.in' => 'Tingkat kelas harus berupa X, XI, atau XII.',
            'jurusan_id.exists' => 'Jurusan yang dipilih tidak valid.',
            'nama.required' => 'Nomor atau nama rombel kelas wajib diisi.',
            'nama.max' => 'Nama rombel kelas maksimal 100 karakter.',
        ]);

        $tingkat = (string) $request->input('tingkat');
        $jurusanId = $request->filled('jurusan_id') ? (int) $request->input('jurusan_id') : null;
        $jurusan = $jurusanId ? Jurusan::find($jurusanId) : null;
        $rawNama = trim((string) $request->input('nama'));

        // 1. Deteksi pola penggabungan beberapa kelas / multiple rombel (cegah pendobelan)
        // A. Mengandung lebih dari satu angka Romawi tingkat (X, XI, XII)
        preg_match_all('/\b(XII|XI|X)\b/i', $rawNama, $matchesRoman);
        if (count($matchesRoman[0]) > 1) {
            throw ValidationException::withMessages([
                'nama' => "Format nama kelas tidak boleh menggabungkan lebih dari satu kelas sekaligus (terdeteksi: '{$rawNama}'). Masukkan hanya satu kelas per input (contoh: 1 atau {$tingkat} " . ($jurusan?->kode ?? '') . " 1).",
            ]);
        }

        // B. Mengandung lebih dari satu kode jurusan
        $allJurusans = Jurusan::pluck('kode')->filter()->all();
        if (!empty($allJurusans)) {
            $jurusanPattern = implode('|', array_map('preg_quote', $allJurusans));
            preg_match_all('/\b(' . $jurusanPattern . ')\b/i', $rawNama, $matchesJurusan);
            if (count($matchesJurusan[0]) > 1) {
                throw ValidationException::withMessages([
                    'nama' => "Format nama kelas tidak boleh menggabungkan beberapa jurusan sekaligus ('{$rawNama}'). Masukkan hanya satu kelas per input.",
                ]);
            }
        }

        // C. Mengandung lebih dari satu angka rombel (misal: "1 2", "1, 2", "1 dan 2", "1/2")
        if (preg_match('/(\d+)\s*(?:,|\/|;|&|\+|dan|sampai|s\/d|\-|\s)\s*(\d+)/i', $rawNama)) {
            throw ValidationException::withMessages([
                'nama' => "Format nama kelas tidak boleh memuat lebih dari satu rombel/kelas sekaligus (seperti '{$rawNama}'). Harap simpan satu per satu (misalkan 1 untuk kelas pertama, lalu buat data baru lagi untuk nomor rombel berikutnya).",
            ]);
        }

        // D. Mengandung konjungsi atau pemisah jamak (dan, s/d, sampai, tanda koma/titik koma)
        if (preg_match('/\b(dan|s\/d|sampai|hingga)\b/i', $rawNama) || preg_match('/[,;]/', $rawNama)) {
            throw ValidationException::withMessages([
                'nama' => "Format nama kelas tidak boleh menggabungkan beberapa kelas sekaligus ('{$rawNama}'). Masukkan satu kelas saja per input.",
            ]);
        }

        // 2. Pemeriksaan kesesuaian tingkat jika diketik lengkap oleh user
        if (!empty($matchesRoman[0])) {
            $foundRoman = strtoupper($matchesRoman[0][0]);
            if ($foundRoman !== strtoupper($tingkat)) {
                throw ValidationException::withMessages([
                    'nama' => "Tingkat pada nama kelas ({$foundRoman}) tidak sesuai dengan pilihan Tingkat ({$tingkat}).",
                ]);
            }
        }

        // 3. Pemeriksaan kesesuaian jurusan jika diketik lengkap oleh user
        if (!empty($allJurusans)) {
            $jurusanPattern = implode('|', array_map('preg_quote', $allJurusans));
            if (preg_match('/\b(' . $jurusanPattern . ')\b/i', $rawNama, $singleJurusanMatch)) {
                $foundJurusan = strtoupper($singleJurusanMatch[1]);
                $expectedJurusan = strtoupper($jurusan?->kode ?? '');
                if ($expectedJurusan === '' || $foundJurusan !== $expectedJurusan) {
                    $expectedLabel = $expectedJurusan ?: 'Tanpa Jurusan';
                    throw ValidationException::withMessages([
                        'nama' => "Jurusan pada nama kelas ({$foundJurusan}) tidak sesuai dengan pilihan Jurusan ({$expectedLabel}).",
                    ]);
                }
            }
        }

        // 4. Normalisasi cerdas (ekstrak kode rombel murni agar tidak dobel nama lengkap)
        $clean = $rawNama;
        $clean = preg_replace('/\b' . preg_quote($tingkat, '/') . '\b/i', '', $clean);
        if ($jurusan?->kode) {
            $clean = preg_replace('/\b' . preg_quote($jurusan->kode, '/') . '\b/i', '', $clean);
        }
        $clean = preg_replace('/\b(kelas|rombel)\b/i', '', $clean);
        $clean = trim(preg_replace('/[\s\-_.]+/', ' ', $clean));

        if ($clean === '') {
            throw ValidationException::withMessages([
                'nama' => "Mohon masukkan nomor rombel atau nama kelas (contoh: 1 atau {$tingkat} " . ($jurusan?->kode ?? '') . " 1).",
            ]);
        }

        if (strlen($clean) > 50) {
            throw ValidationException::withMessages([
                'nama' => 'Nama rombel kelas terlalu panjang (maksimal 50 karakter).',
            ]);
        }

        // 5. Validasi keunikan komposit (tingkat + jurusan_id + nama)
        $existing = Kelas::where('tingkat', $tingkat)
            ->where('jurusan_id', $jurusanId)
            ->where('nama', $clean)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->first();

        $jurusanText = $jurusan?->kode ? " {$jurusan->kode}" : '';
        $namaLengkap = trim("{$tingkat}{$jurusanText} {$clean}");

        if ($existing) {
            throw ValidationException::withMessages([
                'nama' => "Kelas {$namaLengkap} sudah terdaftar. Tidak boleh membuat kelas yang sama.",
            ]);
        }

        return [
            'jurusan_id' => $jurusanId,
            'tingkat' => $tingkat,
            'nama' => $clean,
            'is_active' => (bool) $request->boolean('is_active', true),
        ];
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        if ($kelas->kelasAkademiks()->exists()) {
            return back()->with(
                'error',
                'Kelas tidak dapat dihapus karena sudah digunakan pada data kelas akademik.'
            );
        }

        $kelas->delete();

        return redirect()
            ->route($this->routeName('index'))
            ->with('success', 'Data kelas berhasil dihapus.');
    }

    private function routeName(string $action): string
    {
        $prefix = auth()->user()?->isKepalaSekolah()
            ? 'kepala-sekolah'
            : 'pegawai-tu';

        return "{$prefix}.master.kelas.{$action}";
    }
}
