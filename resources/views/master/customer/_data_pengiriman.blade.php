{{-- Field data pengiriman, dipakai form tambah & edit sekolah. $customer opsional (null di form tambah). --}}
@php($customer = $customer ?? null)

<hr class="my-4">
<h5 class="mb-3"><i class="fas fa-truck text-primary"></i> Data Pengiriman</h5>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label for="kode_zona" class="form-label">Kode Zona</label>
            <input type="text" id="kode_zona" name="kode_zona" maxlength="20"
                class="form-control @error('kode_zona') is-invalid @enderror"
                placeholder="Contoh: BJM-01" value="{{ old('kode_zona', $customer?->kode_zona) }}">
            @error('kode_zona')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="klaster_area" class="form-label">Klaster Area</label>
            <input type="text" id="klaster_area" name="klaster_area" maxlength="100"
                class="form-control @error('klaster_area') is-invalid @enderror"
                placeholder="Contoh: BASIRIH" value="{{ old('klaster_area', $customer?->klaster_area) }}">
            @error('klaster_area')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="jumlah_siswa" class="form-label">Jumlah Siswa / Paket</label>
            <input type="number" id="jumlah_siswa" name="jumlah_siswa" min="0" step="1"
                class="form-control @error('jumlah_siswa') is-invalid @enderror"
                placeholder="0" value="{{ old('jumlah_siswa', $customer?->jumlah_siswa) }}">
            @error('jumlah_siswa')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="nama_operator" class="form-label">Guru / Operator</label>
            <input type="text" id="nama_operator" name="nama_operator" maxlength="255"
                class="form-control @error('nama_operator') is-invalid @enderror"
                placeholder="Nama guru / operator (boleh lebih dari satu)"
                value="{{ old('nama_operator', $customer?->nama_operator) }}">
            @error('nama_operator')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="no_wa_operator" class="form-label">HP Guru / Operator</label>
            <input type="text" id="no_wa_operator" name="no_wa_operator" maxlength="100"
                class="form-control @error('no_wa_operator') is-invalid @enderror"
                placeholder="Contoh: 6281234567890 / 6282112345678"
                value="{{ old('no_wa_operator', $customer?->no_wa_operator) }}">
            @error('no_wa_operator')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>

<div class="form-group">
    <label for="link_google_maps" class="form-label">Link Google Maps</label>
    <input type="text" id="link_google_maps" name="link_google_maps" maxlength="2000"
        class="form-control @error('link_google_maps') is-invalid @enderror"
        placeholder="https://www.google.com/maps/..." value="{{ old('link_google_maps', $customer?->link_google_maps) }}">
    @error('link_google_maps')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="catatan" class="form-label">Catatan</label>
    <textarea id="catatan" name="catatan" rows="2" maxlength="1000"
        class="form-control @error('catatan') is-invalid @enderror"
        placeholder="Catatan pengiriman (opsional)">{{ old('catatan', $customer?->catatan) }}</textarea>
    @error('catatan')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>
