@extends('layouts.app')

@section('title', 'Edit Surat Jalan Customer')

@section('content')
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-edit text-warning"></i> Edit Surat Jalan Customer</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('surat_jalan_customers.index') }}">Surat Jalan</a></li>
            <li class="breadcrumb-item active">Edit</li>
          </ol>
        </div>
      </div>
      @if ($errors->any())
        <div class="alert alert-danger">
          <ul class="mb-0">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif
      @if (session('error'))<div class="alert alert-danger my-2">{{ session('error') }}</div>@endif
      @if (session('success'))<div class="alert alert-success my-2">{{ session('success') }}</div>@endif
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="card card-warning card-outline">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-file"></i> Form Edit Surat Jalan</h3></div>
        <form method="POST" action="{{ route('surat_jalan_customers.update', $sj->id) }}">
          @csrf
          @method('PUT')
          <div class="card-body">
            <div class="row">

              <div class="col-md-4">
                <div class="form-group">
                  <label>Nomor Surat Jalan</label>
                  <input type="text" name="nomor_surat_jalan" class="form-control" value="{{ old('nomor_surat_jalan', $sj->nomor_surat_jalan) }}" placeholder="Kosongkan untuk tetap sama">
                </div>
              </div>

              <div class="col-md-4">
                <div class="form-group">
                  <label>Tanggal <span class="text-danger">*</span></label>
                  <input type="date" name="tanggal" class="form-control" value="{{ old('tanggal', $sj->tanggal) }}" required>
                </div>
              </div>

              <div class="col-md-4">
                <div class="form-group">
                  <label>Ongkos Kirim <span class="text-danger">*</span></label>
                  <input type="text" name="ongkos_kirim" class="form-control rupiah" value="{{ old('ongkos_kirim', number_format($sj->ongkos_kirim ?? 0, 0, ',', '.')) }}" placeholder="Rp 0" required>
                </div>
              </div>

            </div>

            <div class="row">
              <div class="col-md-4">
                <div class="form-group">
                  <label>Customer</label>
                  <input type="text" class="form-control" value="{{ $sj->customer->nama_customer ?? '-' }}" readonly style="background-color: #e9ecef;">
                </div>
              </div>
        
              <div class="col-md-4">
                <div class="form-group">
                  <label>Nomor Order</label>
                  <input type="text" class="form-control"
                    value="{{ optional($sj->customerOrder)->nomor ?? ($sj->nomor_pengeluaran_barang ?? '-') }}"
                    readonly style="background-color: #e9ecef;">
                </div>
              </div>

              <div class="col-md-4">
                <div class="form-group">
                  <label>Kurir <span class="text-danger">*</span></label>
                  <select id="kurir_id" name="kurir_id" class="form-control select2" required>
                    <option value="">- Pilih Kurir -</option>
                    @foreach($kurirs as $k)
                      <option value="{{ $k->id }}" {{ old('kurir_id', $sj->kurir_id) == $k->id ? 'selected' : '' }}>{{ $k->nama_kurir }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-4">
                <div class="form-group">
                  <label>Koli</label>
                  <input type="number" id="jumlah_koli" min="0" class="form-control"
                    value="{{ $sj->jumlah_koli ?? 0 }}" readonly>
                  <small class="form-text text-muted">
                    Otomatis dari total koli seluruh Pengeluaran.
                  </small>
                </div>
              </div>

              <div class="col-md-4">
                <div class="form-group">
                  <label>Karung</label>
                  <input type="number" name="jumlah_karung" min="0" class="form-control" value="{{ old('jumlah_karung', $sj->jumlah_karung ?? 0) }}">
                </div>
              </div>

              <div class="col-md-4">
                <div class="form-group">
                  <label>Kardus</label>
                  <input type="number" name="jumlah_kardus" min="0" class="form-control" value="{{ old('jumlah_kardus', $sj->jumlah_kardus ?? 0) }}">
                </div>
              </div>
            </div>

            <div class="row">
              <div class="col-6">
                <div class="form-group mb-0">
                  <label>Rincian Koli</label>
                  <textarea name="rincian_koli" rows="3" class="form-control" placeholder="(opsional)">{{ old('rincian_koli', $sj->rincian_koli) }}</textarea>
                </div>
              </div>

              <div class="col-6">
                <div class="form-group mb-0">
                  <label>Catatan</label>
                  <textarea name="catatan" class="form-control" rows="3"
                    placeholder="(opsional)">{{ old('catatan', $sj->catatan) }}</textarea>
                </div>
              </div>
            </div>
            <br><br>

            <div class="row">
              <div class="col-12">
                <div class="card card-outline card-secondary">
                  <div class="card-header py-2">
                    <strong>Barang dari Pengeluaran Terpilih</strong>
                  </div>
                  <div class="card-body p-2">
                    <div id="pengeluaran-items" class="table-responsive">
                      @if($outs->isNotEmpty())
                        @php $itemNumber = 1; @endphp
                        <table class="table table-sm table-bordered mb-0">
                          <thead>
                            <tr>
                              <th style="width:50px;" class="text-center">No</th>
                              <th style="width:180px;">Nomor Pengeluaran</th>
                              <th>Barang</th>
                              <th>Varian</th>
                              <th class="text-right" style="width:120px;">Qty</th>
                              <th style="width:120px;">Satuan</th>
                            </tr>
                          </thead>
                          <tbody>
                            @foreach($outs as $selectedOut)
                              @foreach($selectedOut->barangs->whereNull('parent_id') as $parent)
                                <tr style="font-weight:600;background:#fafafa;">
                                  <td class="text-center">{{ $itemNumber++ }}</td>
                                  <td>{{ $selectedOut->nomor }}</td>
                                  <td>{{ optional($parent->barang)->nama_barang ?? '-' }}</td>
                                  <td></td>
                                  <td class="text-right">
                                    {{ $parent->children->isNotEmpty() ? (int) $parent->children->sum('qty') : (int) $parent->qty }}
                                  </td>
                                  <td>{{ $parent->satuan ?? (optional($parent->barang)->satuan ?? '') }}</td>
                                </tr>
                                @foreach($parent->children as $child)
                                  <tr>
                                    <td></td>
                                    <td>{{ $selectedOut->nomor }}</td>
                                    <td>&raquo; {{ optional($parent->barang)->nama_barang ?? '-' }}</td>
                                    <td>{{ optional($child->varianBarang)->nama_varian ?? optional($child->varianBarang)->barcode_varian }}</td>
                                    <td class="text-right">{{ (int) $child->qty }}</td>
                                    <td>{{ $child->satuan ?? ($parent->satuan ?? (optional($parent->barang)->satuan ?? '')) }}</td>
                                  </tr>
                                @endforeach
                              @endforeach
                            @endforeach
                          </tbody>
                        </table>
                      @else
                        <div class="text-muted">Tidak ada data pengeluaran.</div>
                      @endif
                    </div>
                  </div>
                </div>
              </div>
            </div>

          </div>
          <div class="card-footer d-flex justify-content-between">
            <a href="{{ route('surat_jalan_customers.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
            <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Update</button>
          </div>
        </form>
      </div>
    </div>
  </section>
</div>
@endsection

@push('css')
    <link rel="stylesheet" href="{{ \URL::to('/') }}/plugins/select2/css/select2.min.css">
    <link rel="stylesheet" href="{{ \URL::to('/') }}/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
@endpush

@push('js')
    <script src="{{ \URL::to('/') }}/plugins/select2/js/select2.full.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function(){
            $('#kurir_id').select2({
                theme: 'bootstrap4',
                width: '100%',
                allowClear: true,
                placeholder: '- Pilih Kurir -'
            });

            // Format rupiah input
            const rupiahInputs = document.querySelectorAll('.rupiah');
            rupiahInputs.forEach(input => {
                input.addEventListener('keyup', function(e) {
                    let val = this.value.replace(/\D/g, '');
                    this.value = new Intl.NumberFormat('id-ID').format(val);
                });
            });
        });
    </script>
@endpush
