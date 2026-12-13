@php
    $mataPelajaran ??= null;
@endphp

<div class="mb-3">
    <label class="form-label" for="kode">Kode Mata Pelajaran</label>
    <input
        type="text"
        class="form-control text-uppercase @error('kode') is-invalid @enderror"
        id="kode"
        name="kode"
        value="{{ old('kode', $mataPelajaran?->kode) }}"
        placeholder="Contoh: MTK"
        autofocus
    />
    @error('kode')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label" for="nama">Nama Mata Pelajaran</label>
    <input
        type="text"
        class="form-control @error('nama') is-invalid @enderror"
        id="nama"
        name="nama"
        value="{{ old('nama', $mataPelajaran?->nama) }}"
        placeholder="Contoh: Matematika"
    />
    @error('nama')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label" for="kelompok">Kelompok Rapor SMA</label>
    @php
        $selectedKelompok = strtolower((string) old('kelompok', $mataPelajaran?->kelompok ?? 'wajib'));
    @endphp
    <select class="form-select @error('kelompok') is-invalid @enderror" id="kelompok" name="kelompok">
        <option value="wajib" @selected(in_array($selectedKelompok, ['wajib', 'umum', 'a', ''], true))>Kelompok Mata Pelajaran Umum (Wajib)</option>
        <option value="peminatan" @selected(in_array($selectedKelompok, ['peminatan', 'pilihan', 'b'], true))>Kelompok Mata Pelajaran Pilihan / Peminatan</option>
        <option value="mulok" @selected(in_array($selectedKelompok, ['mulok', 'muatan_lokal', 'muatan lokal', 'c'], true))>Muatan Lokal</option>
    </select>
    @error('kelompok')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label" for="urutan">Urutan Tampil di Rapor</label>
    <input
        type="text"
        inputmode="numeric"
        pattern="[0-9]*"
        data-numeric-only
        data-numeric-target="numeric-warning-urutan"
        class="form-control @error('urutan') is-invalid @enderror"
        id="urutan"
        name="urutan"
        value="{{ old('urutan', $mataPelajaran?->urutan ?? 99) }}"
        placeholder="Contoh: 1"
    />
    <div id="numeric-warning-urutan" class="text-danger small mt-1 d-none">
        <i class="bx bx-error-circle me-1"></i>Urutan hanya boleh diisi dengan angka (0-9).
    </div>
    <small class="text-muted">Angka lebih kecil akan ditampilkan lebih atas pada tabel nilai rapor.</small>
    @error('urutan')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-4">
    <div class="form-check form-switch">
        <input
            class="form-check-input @error('is_active') is-invalid @enderror"
            type="checkbox"
            id="is_active"
            name="is_active"
            value="1"
            @checked(old('is_active', $mataPelajaran?->is_active ?? true))
        />
        <label class="form-check-label" for="is_active">Mata pelajaran aktif</label>
        @error('is_active')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>
