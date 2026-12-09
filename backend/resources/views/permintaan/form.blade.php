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
                        <div class="border rounded-2">
                            @foreach($permintaan->lampiran as $lamp)
                                @php
                                    $prevUrl = route('permintaan.lampiran.preview', [$permintaan, $lamp]);
                                @endphp
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 {{ !$loop->last ? 'border-bottom' : '' }}" style="font-size: 0.83rem;">
                                    <span>
                                        {{ $lamp->nama_file }}
                                        <span class="text-muted ms-1">({{ $lamp->ukuran_format }})</span>
                                    </span>
                                    <div class="d-flex align-items-center gap-3">
                                        <button
                                            type="button"
                                            class="btn btn-neutral btn-sm js-local-preview"
                                            data-url="{{ $prevUrl }}"
                                            data-name="{{ $lamp->nama_file }}"
                                            data-mime="{{ $lamp->tipe }}"
                                        >
                                            Pratinjau
                                        </button>
                                        <label class="form-check m-0">
                                            <input class="form-check-input" type="checkbox" name="hapus_lampiran[]" value="{{ $lamp->id }}">
                                            <span class="form-check-label text-danger">Hapus</span>
                                        </label>
                                    </div>
                                </div>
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

                    <!-- Daftar Pratinjau Berkas Baru yang Dipilih -->
                    <div id="selectedFilesPreviewList" class="border rounded-2 mt-2 d-none"></div>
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

<!-- Modal Pratinjau Berkas Sebelum / Sesudah Diunggah -->
<div class="modal fade" id="modalFormPreview" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom py-2 px-3">
                <span class="fw-semibold text-dark text-truncate" id="formPreviewTitle" style="font-size: 0.9rem;">Pratinjau</span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-0 bg-light d-flex align-items-center justify-content-center" style="min-height: 72vh;">
                <div id="formPreviewImgWrap" class="p-3 text-center d-none w-100">
                    <img id="formPreviewImg" src="" alt="Pratinjau" class="img-fluid rounded border bg-white shadow-sm" style="max-height: 70vh;">
                </div>
                <iframe id="formPreviewPdf" src="about:blank" title="Pratinjau PDF" class="w-100 d-none" style="height: 74vh; border: 0;"></iframe>
            </div>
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
        const previewList = document.getElementById('selectedFilesPreviewList');
        const allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
        const allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];
        const maxBytes = 2 * 1024 * 1024;
        let objectUrls = [];

        const modalEl = document.getElementById('modalFormPreview');
        const bsModal = new bootstrap.Modal(modalEl);
        const titleEl = document.getElementById('formPreviewTitle');
        const imgWrap = document.getElementById('formPreviewImgWrap');
        const imgEl = document.getElementById('formPreviewImg');
        const pdfEl = document.getElementById('formPreviewPdf');

        function openPreviewModal(url, name, mime) {
            titleEl.textContent = name;
            if ((mime || '').toLowerCase().startsWith('image/')) {
                pdfEl.classList.add('d-none');
                pdfEl.src = 'about:blank';
                imgEl.src = url;
                imgWrap.classList.remove('d-none');
            } else {
                imgWrap.classList.add('d-none');
                imgEl.src = '';
                pdfEl.src = url;
                pdfEl.classList.remove('d-none');
            }
            bsModal.show();
        }

        document.querySelectorAll('.js-local-preview').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openPreviewModal(this.dataset.url, this.dataset.name, this.dataset.mime);
            });
        });

        modalEl.addEventListener('hidden.bs.modal', function () {
            pdfEl.src = 'about:blank';
            imgEl.src = '';
        });

        function renderSelectedFiles() {
            objectUrls.forEach(function (u) { URL.revokeObjectURL(u); });
            objectUrls = [];
            previewList.innerHTML = '';

            if (!fileInput.files || fileInput.files.length === 0 || !fileInput.checkValidity()) {
                previewList.classList.add('d-none');
                return;
            }

            Array.from(fileInput.files).forEach(function (f, idx) {
                const url = URL.createObjectURL(f);
                objectUrls.push(url);
                const sizeKb = (f.size / 1024).toFixed(1) + ' KB';

                const row = document.createElement('div');
                row.className = 'd-flex justify-content-between align-items-center px-3 py-2' + (idx < fileInput.files.length - 1 ? ' border-bottom' : '');
                row.style.fontSize = '0.82rem';

                const left = document.createElement('span');
                left.className = 'text-truncate pe-2';
                left.textContent = f.name + ' (' + sizeKb + ')';

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-neutral btn-sm flex-shrink-0';
                btn.textContent = 'Pratinjau';
                btn.addEventListener('click', function () {
                    openPreviewModal(url, f.name, f.type || (f.name.toLowerCase().endsWith('.pdf') ? 'application/pdf' : 'image/png'));
                });

                row.appendChild(left);
                row.appendChild(btn);
                previewList.appendChild(row);
            });

            previewList.classList.remove('d-none');
        }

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
            const ok = validateFiles();
            if (form.classList.contains('was-validated') || !ok) {
                fileInput.classList.toggle('is-invalid', !ok);
            }
            renderSelectedFiles();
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
