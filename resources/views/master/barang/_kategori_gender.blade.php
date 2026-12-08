{{--
    Kategori dan gender barang di form Tambah/Edit barang.
    $kategoriBarangs: kategori proyek aktif, $barang: barang yang diedit (tidak ada saat tambah).
--}}
@php
    $b = $barang ?? null;
    $genderSekarang = old('gender', $b?->gender);
@endphp
<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="kategori_barang_id"><i class="fas fa-tags text-primary"></i> Kategori Barang</label>
            <select class="form-control select2 @error('kategori_barang_id') is-invalid @enderror" id="kategori_barang_id" name="kategori_barang_id"
                data-placeholder="-- Tanpa Kategori --" data-allow-clear="true" style="width: 100%">
                <option value=""></option>
                @foreach ($kategoriBarangs as $k)
                    <option value="{{ $k->id }}" @selected((string) old('kategori_barang_id', $b?->kategori_barang_id) === (string) $k->id)>{{ $k->nama_kategori_barang }}</option>
                @endforeach
            </select>
            @error('kategori_barang_id')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
            @if ($kategoriBarangs->isEmpty())
                <small class="form-text text-warning">
                    Belum ada kategori di proyek ini.
                    @can('create.kategori_barangs')
                        <a href="{{ route('kategori_barangs.create') }}" target="_blank">Tambah kategori</a> dulu, lalu muat ulang halaman ini.
                    @else
                        Minta admin menambahkan kategori di Master Kategori Barang.
                    @endcan
                </small>
            @else
                <small class="form-text text-muted">Dipakai untuk pengelompokan di sorting, surat jalan, dan BAST.</small>
            @endif
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="gender"><i class="fas fa-venus-mars text-info"></i> Untuk</label>
            <select class="form-control @error('gender') is-invalid @enderror" id="gender" name="gender">
                <option value="">Umum (L dan P)</option>
                <option value="pria" @selected($genderSekarang === 'pria')>Pria (L)</option>
                <option value="wanita" @selected($genderSekarang === 'wanita')>Wanita (P)</option>
                @if (filled($genderSekarang) && ! in_array($genderSekarang, ['pria', 'wanita'], true))
                    <option value="{{ $genderSekarang }}" selected>{{ $genderSekarang }}</option>
                @endif
            </select>
            @error('gender')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
            <small class="form-text text-muted">Isi untuk barang khusus laki-laki atau perempuan, misalnya celana atau rok.</small>
        </div>
    </div>
</div>
