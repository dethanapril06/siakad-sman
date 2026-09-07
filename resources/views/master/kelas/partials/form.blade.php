@php($kelas ??= null)

<div class="mb-3">
    <label class="form-label" for="tingkat">Tingkat <span class="text-danger">*</span></label>
    <select class="form-select @error('tingkat') is-invalid @enderror" id="tingkat" name="tingkat" autofocus>
        <option value="">Pilih tingkat</option>
        @foreach (['X', 'XI', 'XII'] as $tingkat)
            <option value="{{ $tingkat }}" @selected(old('tingkat', $kelas?->tingkat) === $tingkat)>{{ $tingkat }}</option>
        @endforeach
    </select>
    @error('tingkat')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label" for="jurusan_id">Jurusan</label>
    <select class="form-select @error('jurusan_id') is-invalid @enderror" id="jurusan_id" name="jurusan_id">
        <option value="" data-kode="">Tanpa jurusan</option>
        @foreach ($jurusans as $jurusan)
            <option value="{{ $jurusan->id }}" data-kode="{{ $jurusan->kode }}" @selected((string) old('jurusan_id', $kelas?->jurusan_id) === (string) $jurusan->id)>
                {{ $jurusan->nama }} ({{ $jurusan->kode }})
            </option>
        @endforeach
    </select>
    @error('jurusan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label" for="nama">Nomor / Nama Rombel Kelas <span class="text-danger">*</span></label>
    <input type="text" class="form-control @error('nama') is-invalid @enderror" id="nama" name="nama" value="{{ old('nama', $kelas?->nama) }}" placeholder="Contoh: 1 atau X IPA 1" autocomplete="off" />
    <div class="form-text text-muted mt-1">
        Cukup masukkan nomor rombel (contoh: <strong>1</strong> atau <strong>X IPA 1</strong>). Sistem akan mencatatnya sebagai <strong>1 rombel per kelas</strong> (misal: <strong>X IPA 1</strong>). Jangan menginput gabungan beberapa kelas seperti <em>"X IPA 1 X IPA 2"</em>.
    </div>
    @error('nama')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror

    <!-- Live Preview Card -->
    <div class="card bg-light border mt-3 p-3 shadow-none" id="previewCard">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="text-muted small fw-semibold">
                <i class="bx bx-show me-1"></i> Preview Nama Lengkap Kelas:
            </span>
            <span class="badge bg-primary fs-6 px-3 py-2" id="previewNamaLengkap">{{ $kelas?->nama_lengkap ?? '-' }}</span>
        </div>
        <div id="multiClassAlert" class="alert alert-danger mb-0 mt-2 py-2 px-3 d-none small">
            <i class="bx bx-error-circle me-1"></i> <strong>Perhatian:</strong> Terdeteksi penggabungan beberapa kelas sekaligus. Harap input satu per satu (misal: cukup <strong>1</strong> untuk rombel saat ini, lalu simpan data baru lagi untuk rombel berikutnya).
        </div>
    </div>
</div>

<div class="mb-4">
    <div class="form-check form-switch">
        <input class="form-check-input @error('is_active') is-invalid @enderror" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $kelas?->is_active ?? true)) />
        <label class="form-check-label" for="is_active">Kelas aktif</label>
        @error('is_active')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectTingkat = document.getElementById('tingkat');
    const selectJurusan = document.getElementById('jurusan_id');
    const inputNama = document.getElementById('nama');
    const previewEl = document.getElementById('previewNamaLengkap');
    const alertMulti = document.getElementById('multiClassAlert');

    if (!selectTingkat || !selectJurusan || !inputNama || !previewEl) return;

    function updatePreview() {
        const tingkat = selectTingkat.value.trim();
        const selectedJurusanOption = selectJurusan.options[selectJurusan.selectedIndex];
        const jurusanKode = selectedJurusanOption && selectedJurusanOption.dataset.kode ? selectedJurusanOption.dataset.kode.trim() : '';
        const rawNama = inputNama.value.trim();

        // Check for multi-class or multi-rombel patterns
        const hasMultiRoman = (rawNama.match(/\b(XII|XI|X)\b/gi) || []).length > 1;
        const hasMultiNumbers = /(\d+)\s*(?:,|\/|;|&|\+|dan|sampai|s\/d|\-|\s)\s*(\d+)/i.test(rawNama);
        const hasSeparators = /\b(dan|s\/d|sampai|hingga)\b/i.test(rawNama) || /[,;]/.test(rawNama);

        if (hasMultiRoman || hasMultiNumbers || hasSeparators) {
            if (alertMulti) alertMulti.classList.remove('d-none');
            previewEl.className = 'badge bg-danger fs-6 px-3 py-2';
            previewEl.textContent = 'Format Tidak Valid (Lebih dari 1 Kelas)';
            return;
        }

        if (alertMulti) alertMulti.classList.add('d-none');
        previewEl.className = 'badge bg-primary fs-6 px-3 py-2';

        if (!rawNama && !tingkat) {
            previewEl.textContent = '-';
            return;
        }

        // Clean rawNama if user typed tingkat or jurusan
        let clean = rawNama;
        if (tingkat) {
            clean = clean.replace(new RegExp('\\b' + tingkat + '\\b', 'gi'), '');
        }
        if (jurusanKode) {
            clean = clean.replace(new RegExp('\\b' + jurusanKode + '\\b', 'gi'), '');
        }
        clean = clean.replace(/\b(kelas|rombel)\b/gi, '');
        clean = clean.replace(/[\s\-_.]+/g, ' ').trim();

        const rombel = clean || (rawNama ? rawNama : '...');
        const parts = [tingkat, jurusanKode, rombel].filter(Boolean);
        previewEl.textContent = parts.join(' ') || '-';
    }

    selectTingkat.addEventListener('change', updatePreview);
    selectJurusan.addEventListener('change', updatePreview);
    inputNama.addEventListener('input', updatePreview);

    updatePreview();
});
</script>
@endpush
