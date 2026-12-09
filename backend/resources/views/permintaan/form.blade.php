@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Permintaan' : 'Pengajuan Baru')
@section('page_title', $isEdit ? 'Ubah Permintaan' : 'Pengajuan Baru')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="mb-3 d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h5 fw-semibold mb-1">
                    {{ $isEdit ? 'Ubah Permintaan ' . $permintaan->nomor : 'Pengajuan Permintaan Aplikasi' }}
                </h1>
                <p class="text-muted mb-0" style="font-size: 0.82rem;">
                    Pengusul: {{ $user->perangkatDaerah?->nama ?? '-' }}
                </p>
            </div>
            <a href="{{ $isEdit ? route('permintaan.show', $permintaan) : route('permintaan.index') }}" class="btn btn-neutral btn-sm">
                Kembali
            </a>
        </div>

        <div class="panel p-3 p-md-4">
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
                    <label for="judul" class="form-label">Judul Permintaan <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        name="judul"
                        id="judul"
                        minlength="5"
                        maxlength="200"
                        required
                        value="{{ old('judul', $permintaan?->judul) }}"
                        class="form-control @error('judul') is-invalid @enderror"
                        placeholder="Misal: Sistem Antrean Layanan Kecamatan"
                    >
                    <div class="invalid-feedback">
                        @error('judul') {{ $message }} @else Judul wajib diisi minimal 5 karakter. @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="jenis" class="form-label">Jenis Permintaan <span class="text-danger">*</span></label>
                        <select name="jenis" id="jenis" required class="form-select @error('jenis') is-invalid @enderror">
                            <option value="">Pilih jenis</option>
                            @foreach(\App\Models\Permintaan::JENIS_LABELS as $val => $label)
                                <option value="{{ $val }}" {{ old('jenis', $permintaan?->jenis) === $val ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback">
                            @error('jenis') {{ $message }} @else Pilih salah satu jenis permintaan. @enderror
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="target_tanggal" class="form-label">Target Waktu <span class="text-danger">*</span></label>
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
                            @error('target_tanggal') {{ $message }} @else Tentukan tanggal target penyelesaian yang valid. @enderror
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label">Deskripsi Kebutuhan <span class="text-danger">*</span></label>
                    <textarea
                        name="deskripsi"
                        id="deskripsi"
                        rows="5"
                        minlength="10"
                        required
                        class="form-control @error('deskripsi') is-invalid @enderror"
                        placeholder="Uraikan latar belakang kebutuhan, pengguna sasaran, dan ruang lingkup fitur..."
                    >{{ old('deskripsi', $permintaan?->deskripsi) }}</textarea>
                    <div class="invalid-feedback">
                        @error('deskripsi') {{ $message }} @else Deskripsi wajib diisi minimal 10 karakter. @enderror
                    </div>
                </div>

                @if($isEdit && $permintaan->lampiran->isNotEmpty())
                    <div class="mb-3">
                        <label class="form-label">Lampiran Tersimpan</label>
                        <div class="border rounded-2 divide-y">
                            @foreach($permintaan->lampiran as $lamp)
                                <label class="d-flex justify-content-between align-items-center px-3 py-2 {{ !$loop->last ? 'border-bottom' : '' }}" style="font-size: 0.83rem;">
                                    <span>
                                        {{ $lamp->nama_file }}
                                        <span class="text-muted ms-1">({{ $lamp->ukuran_format }})</span>
                                    </span>
                                    <span class="form-check m-0">
                                        <input class="form-check-input" type="checkbox" name="hapus_lampiran[]" value="{{ $lamp->id }}">
                                        <span class="form-check-label text-danger">Hapus</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mb-4">
                    <label for="lampiran" class="form-label">Lampiran Pendukung <span class="text-muted fw-normal">(opsional)</span></label>
                    <input
                        type="file"
                        name="lampiran[]"
                        id="lampiran"
                        multiple
                        accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                        class="form-control @if($errors->has('lampiran') || $errors->has('lampiran.*')) is-invalid @endif"
                    >
                    <div class="form-text" style="font-size: 0.76rem;">
                        PDF, JPG, atau PNG · Maksimal 2 MB per berkas.
                    </div>
                    <div class="invalid-feedback" id="lampiranErrorMsg">
                        @if($errors->has('lampiran'))
                            {{ $errors->first('lampiran') }}
                        @elseif($errors->has('lampiran.*'))
                            {{ $errors->first('lampiran.*') }}
                        @else
                            Pastikan format PDF/JPG/PNG dengan ukuran maksimal 2 MB.
                        @endif
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ $isEdit ? route('permintaan.show', $permintaan) : route('permintaan.index') }}" class="btn btn-neutral">
                        Batal
                    </a>
                    <button type="submit" class="btn btn-primary">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Kirim Pengajuan' }}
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
        const maxBytes = 2 * 1024 * 1024;

        function validateFiles() {
            fileInput.setCustomValidity('');
            if (!fileInput.files || fileInput.files.length === 0) return true;

            if (fileInput.files.length > 5) {
                const msg = 'Maksimal 5 berkas lampiran.';
                fileInput.setCustomValidity(msg);
                fileError.textContent = msg;
                return false;
            }
            for (const f of fileInput.files) {
                const ext = (f.name.split('.').pop() || '').toLowerCase();
                if (!allowedExt.includes(ext) || (f.type && !allowedTypes.includes(f.type))) {
                    const msg = `Berkas "${f.name}" harus berformat PDF, JPG, atau PNG.`;
                    fileInput.setCustomValidity(msg);
                    fileError.textContent = msg;
                    return false;
                }
                if (f.size > maxBytes) {
                    const msg = `Ukuran "${f.name}" melebihi batas 2 MB.`;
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
