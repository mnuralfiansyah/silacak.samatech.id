@csrf
<div class="card-body">
    <div class="form-group">
        <label for="nama_satuan">Nama Satuan <span class="text-danger">*</span></label>
        <input id="nama_satuan" name="nama_satuan" class="form-control @error('nama_satuan') is-invalid @enderror" value="{{ old('nama_satuan', $satuan_barang->nama_satuan ?? '') }}" maxlength="50" required>
        @error('nama_satuan')<span class="invalid-feedback">{{ $message }}</span>@enderror
        <small class="form-text text-muted">Nama satuan yang sudah digunakan barang atau transaksi tidak dapat diubah atau dihapus.</small>
    </div>
    <div class="form-group">
        <label for="deskripsi">Deskripsi</label>
        <textarea id="deskripsi" name="deskripsi" class="form-control @error('deskripsi') is-invalid @enderror" rows="3" maxlength="1000">{{ old('deskripsi', $satuan_barang->deskripsi ?? '') }}</textarea>
        @error('deskripsi')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>
</div>
<div class="card-footer">
    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Simpan</button>
    <a href="{{ route('satuan_barangs.index') }}" class="btn btn-secondary">Kembali</a>
</div>
