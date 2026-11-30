{{--
    Unggah gambar dengan pratinjau.
    Variabel: $nama (nama input), $label, $petunjuk, $url (gambar tersimpan atau null),
    $path (path tersimpan), $maksMb, $bentuk ('logo' kotak kecil, 'kop' lebar).
--}}
@php
    $idInput = 'unggah_' . $nama;
    $tinggi = $bentuk === 'logo' ? '96px' : '120px';
@endphp
<div class="form-group unggah-gambar" data-maks-mb="{{ $maksMb }}">
    <label for="{{ $idInput }}">{{ $label }}</label>

    <div class="border rounded p-2 mb-2 bg-light d-flex align-items-center" style="min-height: {{ $tinggi }}; gap: .75rem">
        <div class="d-flex align-items-center justify-content-center bg-white border rounded flex-shrink-0"
            style="height: {{ $tinggi }}; {{ $bentuk === 'logo' ? 'width:' . $tinggi : 'width:60%' }}; overflow:hidden">
            <img class="pratinjau-gambar" src="{{ $url }}" alt="Pratinjau {{ strtolower($label) }}"
                style="max-width:100%; max-height:100%; object-fit:contain; {{ $url ? '' : 'display:none' }}">
            <span class="pratinjau-kosong text-muted small text-center px-2" style="{{ $url ? 'display:none' : '' }}">
                <i class="far fa-image fa-2x d-block mb-1"></i>
                {{ $path ? 'File tidak ditemukan' : 'Belum ada gambar' }}
            </span>
        </div>
        <div class="small" style="min-width:0">
            <div class="keterangan-tersimpan" @if (! $path) style="display:none" @endif>
                <span class="badge badge-secondary">Tersimpan</span>
                <div class="text-muted text-break mt-1">{{ $path }}</div>
            </div>
            <div class="keterangan-baru" style="display:none">
                <span class="badge badge-warning">Baru, belum disimpan</span>
                <div class="nama-file text-break mt-1"></div>
                <button type="button" class="btn btn-link btn-sm p-0 batal-pilih"><i class="fas fa-undo"></i> Batal ganti</button>
            </div>
        </div>
    </div>

    <input type="file" id="{{ $idInput }}" name="{{ $nama }}" accept="image/png,image/jpeg"
        class="form-control-file @error($nama) is-invalid @enderror">
    <small class="form-text text-muted">{{ $petunjuk }}</small>
    <div class="invalid-feedback d-block pesan-gambar">@error($nama){{ $message }}@enderror</div>
</div>
