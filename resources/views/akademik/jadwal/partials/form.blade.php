@php
    $jadwal ??= null;
    $jamMulai = old('jam_mulai', $jadwal?->jam_mulai ? substr($jadwal->jam_mulai, 0, 5) : null);
    $jamSelesai = old('jam_selesai', $jadwal?->jam_selesai ? substr($jadwal->jam_selesai, 0, 5) : null);
@endphp

<div class="mb-3">
    <label class="form-label" for="mengajar_id">Penugasan Mengajar <span class="text-danger">*</span></label>
    <select class="form-select @error('mengajar_id') is-invalid @enderror" id="mengajar_id" name="mengajar_id" autofocus>
        <option value="">Pilih penugasan mengajar</option>
        @forelse ($mengajars as $mengajar)
            <option value="{{ $mengajar->id }}"
                data-guru-id="{{ $mengajar->guru_id }}"
                data-guru-nama="{{ $mengajar->guru?->nama ?? 'Guru' }}"
                data-kelas-id="{{ $mengajar->kelas_akademik_id }}"
                data-kelas-nama="{{ $mengajar->kelasAkademik?->nama_lengkap ?? 'Kelas' }}"
                data-mapel-nama="{{ $mengajar->mataPelajaran?->nama ?? 'Mapel' }}"
                @selected((string) old('mengajar_id', $jadwal?->mengajar_id) === (string) $mengajar->id)>
                {{ $mengajar->guru?->nama ?? '-' }} |
                {{ $mengajar->mataPelajaran?->nama ?? '-' }} |
                {{ $mengajar->kelasAkademik?->nama_lengkap ?? '-' }} |
                {{ $mengajar->semester?->nama_lengkap ?? '-' }}
            </option>
        @empty
            <option value="" disabled>Semua penugasan mengajar untuk semester aktif sudah memiliki jadwal</option>
        @endforelse
    </select>
    @error('mengajar_id')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    @if ($mengajars->isEmpty() && ! $jadwal)
        <small class="text-muted d-block mt-1">
            <i class="bx bx-info-circle me-1"></i> Seluruh penugasan mengajar pada semester aktif telah memiliki jadwal pembelajaran.
        </small>
    @endif
</div>

<div class="mb-3">
    <label class="form-label" for="ruangan_id">Ruangan</label>
    <select class="form-select @error('ruangan_id') is-invalid @enderror" id="ruangan_id" name="ruangan_id">
        <option value="">Tanpa ruangan</option>
        @foreach ($ruangans as $ruangan)
            <option value="{{ $ruangan->id }}" @selected((string) old('ruangan_id', $jadwal?->ruangan_id) === (string) $ruangan->id)>
                {{ $ruangan->nama }}{{ $ruangan->kode ? ' - ' . $ruangan->kode : '' }}
            </option>
        @endforeach
    </select>
    @error('ruangan_id')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label" for="hari">Hari <span class="text-danger">*</span></label>
    <select class="form-select @error('hari') is-invalid @enderror" id="hari" name="hari">
        <option value="">Pilih hari</option>
        @foreach (['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'] as $hari)
            <option value="{{ $hari }}" @selected(old('hari', $jadwal?->hari) === $hari)>{{ ucfirst($hari) }}</option>
        @endforeach
    </select>
    @error('hari')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label" for="jam_mulai">Jam Mulai <span class="text-danger">*</span></label>
        <input
            type="time"
            class="form-control @error('jam_mulai') is-invalid @enderror"
            id="jam_mulai"
            name="jam_mulai"
            value="{{ $jamMulai }}"
        />
        @error('jam_mulai')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label" for="jam_selesai">Jam Selesai <span class="text-danger">*</span></label>
        <input
            type="time"
            class="form-control @error('jam_selesai') is-invalid @enderror"
            id="jam_selesai"
            name="jam_selesai"
            value="{{ $jamSelesai }}"
        />
        @error('jam_selesai')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<!-- Live Conflict Check Box -->
<div id="conflictAlertBox" class="mb-4 d-none">
    <div id="conflictSuccess" class="alert alert-success d-none mb-0 py-2 px-3 small d-flex align-items-center gap-2">
        <i class="bx bx-check-circle fs-5"></i>
        <div><strong>Jadwal Aman:</strong> Guru, kelas, dan ruangan bebas dari bentrok waktu pada jam ini.</div>
    </div>
    <div id="conflictWarning" class="alert alert-danger d-none mb-0 py-2 px-3 small">
        <div class="d-flex align-items-start gap-2">
            <i class="bx bx-error-circle fs-5 mt-1 text-danger"></i>
            <div>
                <strong class="d-block mb-1">Peringatan Bentrok Waktu Terdeteksi:</strong>
                <ul class="mb-0 ps-3" id="conflictList"></ul>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const existingJadwals = @json($existingJadwals ?? []);
    const currentJadwalId = @json($jadwal?->id ?? null);

    const selectMengajar = document.getElementById('mengajar_id');
    const selectRuangan = document.getElementById('ruangan_id');
    const selectHari = document.getElementById('hari');
    const inputJamMulai = document.getElementById('jam_mulai');
    const inputJamSelesai = document.getElementById('jam_selesai');

    const boxContainer = document.getElementById('conflictAlertBox');
    const successBox = document.getElementById('conflictSuccess');
    const warningBox = document.getElementById('conflictWarning');
    const listEl = document.getElementById('conflictList');

    function checkConflict() {
        if (!selectMengajar || !selectHari || !inputJamMulai || !inputJamSelesai) return;

        const selectedMengajarOpt = selectMengajar.options[selectMengajar.selectedIndex];
        const guruId = selectedMengajarOpt && selectedMengajarOpt.dataset.guruId ? parseInt(selectedMengajarOpt.dataset.guruId, 10) : null;
        const guruNama = selectedMengajarOpt ? selectedMengajarOpt.dataset.guruNama : 'Guru';
        const kelasId = selectedMengajarOpt && selectedMengajarOpt.dataset.kelasId ? parseInt(selectedMengajarOpt.dataset.kelasId, 10) : null;

        const ruanganId = selectRuangan && selectRuangan.value ? parseInt(selectRuangan.value, 10) : null;
        const hari = selectHari.value;
        const jamMulai = inputJamMulai.value;
        const jamSelesai = inputJamSelesai.value;

        // If time or day or mengajar is incomplete, hide box
        if (!guruId || !hari || !jamMulai || !jamSelesai || jamMulai >= jamSelesai) {
            boxContainer.classList.add('d-none');
            return;
        }

        const conflicts = [];

        existingJadwals.forEach(j => {
            // Ignore current jadwal being edited
            if (currentJadwalId && parseInt(j.id, 10) === parseInt(currentJadwalId, 10)) {
                return;
            }

            if (j.hari !== hari) {
                return;
            }

            // Check time overlap: j.jam_mulai < jamSelesai && j.jam_selesai > jamMulai
            if (j.jam_mulai < jamSelesai && j.jam_selesai > jamMulai) {
                // 1. Bentrok Guru
                if (guruId && parseInt(j.guru_id, 10) === guruId) {
                    conflicts.push(`<strong>Bentrok Guru:</strong> ${guruNama} sudah memiliki jadwal di kelas <strong>${j.kelas_nama}</strong> (${j.jam_mulai} - ${j.jam_selesai}).`);
                }

                // 2. Bentrok Kelas
                if (kelasId && parseInt(j.kelas_id, 10) === kelasId) {
                    conflicts.push(`<strong>Bentrok Kelas:</strong> Kelas sudah memiliki jadwal pembelajaran lain pada jam tersebut (${j.jam_mulai} - ${j.jam_selesai}).`);
                }

                // 3. Bentrok Ruangan
                if (ruanganId && j.ruangan_id && parseInt(j.ruangan_id, 10) === ruanganId) {
                    conflicts.push(`<strong>Bentrok Ruangan:</strong> Ruangan ${j.ruangan_nama || 'terpilih'} sedang digunakan kelas ${j.kelas_nama} (${j.jam_mulai} - ${j.jam_selesai}).`);
                }
            }
        });

        boxContainer.classList.remove('d-none');

        if (conflicts.length > 0) {
            successBox.classList.add('d-none');
            warningBox.classList.remove('d-none');
            listEl.innerHTML = conflicts.map(c => `<li>${c}</li>`).join('');
        } else {
            warningBox.classList.add('d-none');
            successBox.classList.remove('d-none');
            listEl.innerHTML = '';
        }
    }

    selectMengajar.addEventListener('change', checkConflict);
    if (selectRuangan) selectRuangan.addEventListener('change', checkConflict);
    selectHari.addEventListener('change', checkConflict);
    inputJamMulai.addEventListener('input', checkConflict);
    inputJamSelesai.addEventListener('input', checkConflict);

    // Initial check
    checkConflict();
});
</script>
@endpush
