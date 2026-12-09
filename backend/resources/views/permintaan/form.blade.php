@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Permintaan' : 'Ajukan Permintaan')
@section('page_title', $isEdit ? 'Ubah Permintaan ' . $permintaan->nomor : 'Formulir Pengajuan Permintaan Aplikasi')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="card-clean p-3 p-md-4">
            <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                <div>
                    <h2 class="h6 fw-bold mb-1">
                        {{ $isEdit ? 'Perbarui Data Permintaan (' . $permintaan->nomor . ')' : 'Formulir Permintaan Baru' }}
                    </h2>
                    <small class="text-muted">
                        Perangkat Daerah Pengusul: <strong>{{ $user->perangkatDaerah?->nama ?? '-' }}</strong>
                    </small>
                </div>
                <a href="{{ $isEdit ? route('permintaan.show', $permintaan) : route('permintaan.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>

            <form
                action="{{ $isEdit ? route('permintaan.update', $permintaan) : route('permintaan.store') }}"
                method="POST"
                enctype="multipart/form-data"
                class="needs-validation"
                novalidate
                id="formPermintaan"
            >
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif

                <div class="mb-3">
                    <label for="judul" class="form-label fw-semibold small">Judul Permintaan <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        name="judul"
                        id="judul"
                        minlength="5"
                        maxlength="200"
                        required
                        value="{{ old('judul', $permintaan?->judul) }}"
                        class="form-control @error('judul') is-invalid @enderror"
                        placeholder="Contoh: Aplikasi Antrean Layanan Terpadu Kecamatan"
                    >
                    <div class="invalid-feedback">
                        @error('judul') {{ $message }} @else Judul permintaan wajib diisi (minimal 5 karakter). @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="jenis" class="form-label fw-semibold small">Jenis Permintaan <span class="text-danger">*</span></label>
                        <select name="jenis" id="jenis" required class="form-select @error('jenis') is-invalid @enderror">
                            <option value="">-- Pilih Jenis Permintaan --</option>
                            @foreach(\App\Models\Permintaan::JENIS_LABELS as $val => $label)
                                <option value="{{ $val }}" {{ old('jenis', $permintaan?->jenis) === $val ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback">
                            @error('jenis') {{ $message }} @else Silakan pilih jenis permintaan. @enderror
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="target_tanggal" class="form-label fw-semibold small">Target Waktu Penyelesaian <span class="text-danger">*</span></label>
                        <input
                            type="date"
                            name="target_tanggal"
                            id="target_tanggal"
                            required
                            @if(!$isEdit) min="{{ now()->format('Y-m-d') }}" @endif
                            value="{{ old('target_tanggal', $permintaan?->target_tanggal?->format('Y-m-d')) }}"
                            class="form-control @error('target_tanggal') is-invalid @enderror"
                        >
                        <div class="invalid-feedback">
                            @error('target_tanggal') {{ $message }} @else Target tanggal penyelesaian wajib diisi dengan tanggal yang valid. @enderror
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label fw-semibold small">Deskripsi Kebutuhan Lengkap <span class="text-danger">*</span></label>
                    <textarea
                        name="deskripsi"
                        id="deskripsi"
                        rows="5"
                        minlength="10"
                        required
                        class="form-control @error('deskripsi') is-invalid @enderror"
                        placeholder="Jelaskan permasalahan saat ini, pengguna sasaran, serta fitur atau perbaikan yang dibutuhkan..."
                    >{{ old('deskripsi', $permintaan?->deskripsi) }}</textarea>
                    <div class="invalid-feedback">
                        @error('deskripsi') {{ $message }} @else Deskripsi kebutuhan wajib diisi (minimal 10 karakter). @enderror
                    </div>
                </div>

                @if($isEdit && $permintaan->lampiran->isNotEmpty())
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Lampiran Tersimpan</label>
                        <div class="list-group">
                            @foreach($permintaan->lampiran as $lamp)
                                <label class="list-group-item d-flex justify-content-between align-items-center small">
                                    <div>
                                        <i class="bi bi-paperclip me-1"></i>
                                        <strong>{{ $lamp->nama_file }}</strong>
                                        <span class="text-muted">({{ $lamp->ukuran_format }})</span>
                                    </div>
                                    <div class="form-check m-0">
                                        <input class="form-check-input" type="checkbox" name="hapus_lampiran[]" value="{{ $lamp->id }}" id="hapusLamp{{ $lamp->id }}">
                                        <span class="form-check-label text-danger">Hapus</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mb-4">
                    <label for="lampiran" class="form-label fw-semibold small">Unggah Lampiran Pendukung (Opsional)</label>
                    <input
                        type="file"
                        name="lampiran[]"
                        id="lampiran"
                        multiple
                        accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                        class="form-control @if($errors->has('lampiran') || $errors->has('lampiran.*')) is-invalid @endif"
                    >
                    <div class="form-text">
                        Format yang diizinkan hanya <strong>PDF, JPG, atau PNG</strong> dengan ukuran maksimal <strong>2 MB</strong> per berkas (maksimal 5 berkas).
                    </div>
                    <div class="invalid-feedback" id="lampiranErrorMsg">
                        @if($errors->has('lampiran'))
                            {{ $errors->first('lampiran') }}
                        @elseif($errors->has('lampiran.*'))
                            {{ $errors->first('lampiran.*') }}
                        @else
                            Berkas tidak valid. Pastikan format PDF/JPG/PNG dan ukuran maksimal 2 MB.
                        @endif
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ $isEdit ? route('permintaan.show', $permintaan) : route('permintaan.index') }}" class="btn btn-light border">
                        Batal
                    </a>
                    <button type="submit" class="btn btn-primary fw-semibold px-4">
                        <i class="bi bi-send-check me-1"></i>
                        {{ $isEdit ? 'Simpan Perubahan' : 'Kirim Permintaan' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('formPermintaan');
        const fileInput = document.getElementById('lampiran');
        const fileError = document.getElementById('lampiranErrorMsg');
        const allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
        const allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];
        const maxBytes = 2 * 1024 * 1024; // 2 MB

        function validateFiles() {
            fileInput.setCustomValidity('');
            if (!fileInput.files || fileInput.files.length === 0) {
                return true;
            }
            if (fileInput.files.length > 5) {
                const msg = 'Maksimal 5 berkas lampiran yang dapat diunggah sekaligus.';
                fileInput.setCustomValidity(msg);
                fileError.textContent = msg;
                return false;
            }
            for (const f of fileInput.files) {
                const ext = (f.name.split('.').pop() || '').toLowerCase();
                if (!allowedExt.includes(ext) || (f.type && !allowedTypes.includes(f.type))) {
                    const msg = `Berkas "${f.name}" ditolak. Hanya format PDF, JPG, atau PNG yang diizinkan.`;
                    fileInput.setCustomValidity(msg);
                    fileError.textContent = msg;
                    return false;
                }
                if (f.size > maxBytes) {
                    const msg = `Ukuran berkas "${f.name}" melebihi batas maksimal 2 MB.`;
                    fileInput.setCustomValidity(msg);
                    fileError.textContent = msg;
                    return false;
                }
            }
            return true;
        }

        fileInput.addEventListener('change', function () {
            validateFiles();
            if (form.classList.contains('was-validated')) {
                fileInput.classList.toggle('is-invalid', !fileInput.checkValidity());
            }
        });

        form.addEventListener('submit', function (event) {
            const filesOk = validateFiles();
            if (!filesOk || !form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    })();
</script>
@endpush
