@extends('layouts.app')

@section('title', 'Surat Jalan Customer')

@section('content')
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-truck text-primary"></i> Surat Jalan Customer</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
            <li class="breadcrumb-item active">Surat Jalan Customer</li>
          </ol>
        </div>
      </div>
      @if (session('success'))<div class="alert alert-success my-2">{{ session('success') }}</div>@endif
      @if (session('error'))<div class="alert alert-danger my-2">{{ session('error') }}</div>@endif
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="card card-primary card-outline">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title"><i class="fas fa-list"></i> Daftar Surat Jalan</h3>
          <div class="card-tools">
            @can('view.surat_jalan_customers')
              <a href="{{ route('surat_jalan_customers.export', request()->except(['page', 'per_page'])) }}" class="btn btn-success btn-sm mr-2"><i class="fas fa-file-excel"></i> Export Excel</a>
            @endcan
            @can('create.surat_jalan_customers')
              <a href="{{ route('surat_jalan_customers.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Buat Surat Jalan</a>
            @endcan
          </div>
        </div>
        <div class="card-body">
          <form method="GET" action="{{ route('surat_jalan_customers.index') }}" class="mb-3">
            <div class="bg-light rounded p-2">
              <div class="d-flex flex-wrap align-items-end" style="gap:.75rem;">
                <div style="min-width:240px;">
                  <label class="mb-1 small">Pencarian</label>
                  <input type="text" name="search" class="form-control form-control-sm" placeholder="Nomor SJ / Order / Sekolah" value="{{ request('search') }}">
                </div>
                <div style="min-width:200px;">
                  <label class="mb-1 small">Kabupaten / Kota</label>
                  <select name="kota_id" class="form-control form-control-sm">
                    <option value="">Semua</option>
                    @foreach($kotas as $kota)
                      <option value="{{ $kota->id }}" {{ (int) request('kota_id') === (int) $kota->id ? 'selected' : '' }}>{{ $kota->nama_kota }}</option>
                    @endforeach
                  </select>
                </div>
                <div>
                  <label class="mb-1 small">Dari</label>
                  <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                </div>
                <div>
                  <label class="mb-1 small">Sampai</label>
                  <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                </div>
                <div>
                  <label class="mb-1 small">Status</label>
                  <select name="is_verified" class="form-control form-control-sm">
                    <option value="" {{ request('is_verified','')===''?'selected':'' }}>Semua</option>
                    <option value="not_verified" {{ request('is_verified')==='not_verified'?'selected':'' }}>Belum diverifikasi</option>
                    <option value="shipping" {{ request('is_verified')==='shipping'?'selected':'' }}>Proses Pengiriman</option>
                    <option value="done" {{ request('is_verified')==='done'?'selected':'' }}>Selesai</option>
                  </select>
                </div>
                <div>
                  <label class="mb-1 small">Status Sorting</label>
                  <select name="status_sorting" class="form-control form-control-sm">
                    <option value="" {{ request('status_sorting','')===''?'selected':'' }}>Semua</option>
                    @foreach(\App\Services\StatusSortingService::LABEL as $nilaiSorting => $labelSorting)
                      <option value="{{ $nilaiSorting }}" {{ request('status_sorting')===$nilaiSorting?'selected':'' }}>{{ $labelSorting }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="ml-auto">
                  <label class="mb-1 small">Per Halaman</label>
                  <select name="per_page" class="form-control form-control-sm">
                    @foreach([10,25,50,100] as $pp)
                      <option value="{{ $pp }}" {{ (int)request('per_page',10)===$pp?'selected':'' }}>{{ $pp }}</option>
                    @endforeach
                  </select>
                </div>
                <div>
                  <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Tampilkan</button>
                  <a href="{{ route('surat_jalan_customers.index') }}" class="btn btn-secondary btn-sm"><i class="fas fa-redo"></i> Reset</a>
                </div>
              </div>
            </div>
          </form>

          <div class="table-responsive">
            <table class="table table-bordered table-hover">
              <thead class="thead-light">
                <tr>
                  <th class="text-center" style="width:5%">No</th>
                  <th>Nomor SJ</th>
                  <th>Tanggal</th>
                  <th>Nomor Order</th>
                  <th>Sekolah</th>
                  <th>Kurir</th>
                  <th class="text-right">Koli</th>
                  <th class="text-right">Karung</th>
                  <th class="text-right">Kardus</th>
                  <th>Status</th>
                  <th>Status Sorting</th>
                  <th class="text-center" style="width:10%">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse($surat_jalan_customers as $idx => $sj)
                  @php
                    $isVerif = ($sj->status_pengiriman === 'verified');
                    $isTerima = (bool)($sj->is_terima ?? false);
                    $rowClass = '';
                    if(!$isVerif && !$isTerima) { $rowClass = 'table-danger'; }
                    elseif($isVerif && !$isTerima) { $rowClass = 'table-warning'; }
                    else { $rowClass = ''; }
                  @endphp
                  <tr id="row-{{ $sj->id }}" class="{{ $rowClass }}">
                    <td class="text-center">{{ $surat_jalan_customers->firstItem() + $idx }}</td>
                    <td>
                      <strong>{{ $sj->nomor_surat_jalan }}</strong>
                      @if($sj->induk)
                        <br><span class="badge badge-info" title="Dicetak gabungan, selesai bersama induknya">Gabung ke {{ $sj->induk->nomor_surat_jalan }}</span>
                      @elseif((int) ($sj->jumlah_anggota_gabungan ?? 0) > 0)
                        <br><span class="badge badge-primary" title="QR surat jalan ini dipakai untuk cetak gabungan">Induk gabungan ({{ (int) $sj->jumlah_anggota_gabungan + 1 }} SJ)</span>
                      @endif
                    </td>
                    <td>{{ optional($sj->tanggal)->format('d/m/Y') }}</td>
                    <td>{{ optional($sj->customerOrder)->nomor ?? $sj->nomor_pengeluaran_barang }}</td>
                    <td>{{ $sj->nama_customer ?? optional($sj->customer)->nama_customer ?? '-' }}</td>
                    <td>{{ $sj->nama_kurir ?? optional($sj->kurir)->nama_kurir ?? '-' }}</td>
                    <td class="text-right">{{ number_format((int)($sj->jumlah_koli ?? 0)) }}</td>
                    <td class="text-right">{{ number_format((int)($sj->jumlah_karung ?? 0)) }}</td>
                    <td class="text-right">{{ number_format((int)($sj->jumlah_kardus ?? 0)) }}</td>
                    <td>
                      @if(!$isVerif && !$isTerima)
                         Belum diverifikasi
                      @elseif($isVerif && !$isTerima)
                        Proses Pengiriman
                      @else
                         Selesai
                      @endif
                    </td>
                    @php $sorting = $sj->customer_order_id ? $statusSorting->get((int) $sj->customer_order_id) : null; @endphp
                    <td>
                      @if($sorting)
                        <a href="javascript:void(0)" role="button" class="badge {{ $sorting['badge'] }} btn-status-sorting"
                          data-url="{{ route('surat_jalan_customers.status_sorting', $sj->id) }}" title="Lihat rincian sorting">{{ $sorting['label'] }} <i class="fas fa-info-circle"></i></a>
                        <div class="small text-muted text-nowrap mt-1">{{ number_format($sorting['sortir'], 0, ',', '.') }} / {{ number_format($sorting['order'], 0, ',', '.') }} disortir</div>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </td>
                    <td class="text-center">
                      <div class="btn-group" role="group">
                        <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                          <i class="fas fa-cog"></i> Aksi
                        </button>
                        <div class="dropdown-menu dropdown-menu-right sj-aksi-menu">
                          @can('view.surat_jalan_customers')
                            <a class="dropdown-item" href="{{ route('surat_jalan_customers.show', $sj->id) }}">
                              <i class="fas fa-eye text-info"></i> Detail
                            </a>
                            <a class="dropdown-item" href="{{ route('surat_jalan_customers.print', $sj->id) }}" target="_blank" rel="noopener">
                              <i class="fas fa-print text-primary"></i> Cetak PDF (Semua)
                            </a>
                            @if((int) ($sj->jumlah_sj_satu_order ?? 0) > 1)
                              <a class="dropdown-item btn-gabungan" href="javascript:void(0)" data-url="{{ route('surat_jalan_customers.gabungan', $sj->id) }}">
                                <i class="fas fa-layer-group text-primary"></i> Cetak Gabungan ({{ (int) $sj->jumlah_sj_satu_order }} SJ)
                              </a>
                            @endif

                            <a class="dropdown-item" href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'data_siswa']) }}" target="_blank" rel="noopener">
                              <i class="fas fa-users text-primary"></i> Cetak Data Siswa
                            </a>


                            <a class="dropdown-item" href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'bast']) }}" target="_blank" rel="noopener">
                              <i class="fas fa-file-signature text-primary"></i> Cetak BAST
                            </a>
                            <a class="dropdown-item" href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'surat_jalan']) }}" target="_blank" rel="noopener">
                              <i class="fas fa-file-alt text-primary"></i> Cetak Surat Jalan
                            </a>
                            <a class="dropdown-item" href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'surat_jalan_v2']) }}" target="_blank" rel="noopener">
                              <i class="fas fa-file-alt text-primary"></i> Cetak Surat Jalan V2
                            </a>
                            <a class="dropdown-item" href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'checklist_barang']) }}" target="_blank" rel="noopener">
                              <i class="fas fa-clipboard-list text-primary"></i> Cetak Checklist Barang
                            </a>
                            <a class="dropdown-item" href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'checklist_barang_v2']) }}" target="_blank" rel="noopener">
                              <i class="fas fa-clipboard-list text-primary"></i> Cetak Checklist Barang V2
                            </a>
                            {{-- <a class="dropdown-item" href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'checklist_koli']) }}" target="_blank" rel="noopener">
                              <i class="fas fa-boxes text-primary"></i> Cetak Checklist Koli
                            </a> --}}
                            <a class="dropdown-item" href="{{ route('surat_jalan_customers.print_label_koli', $sj->id) }}" target="_blank" rel="noopener">
                              <i class="fas fa-box text-primary"></i> Cetak Label Koli ({{ (int) ($sj->jumlah_koli ?? 0) }})
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="{{ route('surat_jalan_customers.dokumen_tambahan', $sj->id) }}">
                              <i class="fas fa-paperclip text-info"></i> Dokumen Tambahan
                            </a>
                          @endcan
                          @can('edit.surat_jalan_customers')
                            @if($sj->status_pengiriman !== 'verified')
                              <a class="dropdown-item" href="{{ route('surat_jalan_customers.edit', $sj->id) }}">
                                <i class="fas fa-edit text-warning"></i> Edit
                              </a>
                            @endif
                          @endcan
                          @if($sj->status_pengiriman === 'verified')
                            @if(!$isTerima)
                              @can('edit.surat_jalan_customers')
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="{{ route('surat_jalan_customers.show', $sj->id) }}#form-penyelesaian">
                                  <i class="fas fa-check-circle text-primary"></i> Selesaikan Pengiriman
                                </a>
                              @endcan
                              @can('unverifikasi.surat_jalan_customers')
                                <a class="dropdown-item btn-unverify" href="javascript:void(0)" data-id="{{ $sj->id }}" data-nomor="{{ $sj->nomor_surat_jalan }}" data-action="{{ route('surat_jalan_customers.unverify', $sj->id) }}">
                                  <i class="fas fa-undo text-secondary"></i> Batalkan Verifikasi
                                </a>
                              @endcan
                            @endif
                          @else
                            @can('verifikasi.surat_jalan_customers')
                              <div class="dropdown-divider"></div>
                              <a class="dropdown-item btn-verify" href="javascript:void(0)" data-id="{{ $sj->id }}" data-nomor="{{ $sj->nomor_surat_jalan }}" data-action="{{ route('surat_jalan_customers.verify', $sj->id) }}">
                                <i class="fas fa-check text-success"></i> Verifikasi
                              </a>
                            @endcan
                            @can('delete.surat_jalan_customers')
                              <a class="dropdown-item btn-delete" href="javascript:void(0)" data-id="{{ $sj->id }}" data-name="{{ $sj->nomor_surat_jalan }}" data-action="{{ route('surat_jalan_customers.destroy', $sj->id) }}">
                                <i class="fas fa-trash text-danger"></i> Hapus
                              </a>
                            @endcan
                          @endif
                        </div>
                      </div>
                      @can('delete.surat_jalan_customers')
                        <form id="delete-form-{{ $sj->id }}" action="{{ route('surat_jalan_customers.destroy', $sj->id) }}" method="POST" style="display:none;">@csrf @method('DELETE')</form>
                      @endcan
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="12" class="text-center text-muted">
                      <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                      <p>Tidak ada data surat jalan</p>
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="mt-3">
            <div class="row">
              <div class="col-md-6">
                <p class="text-muted">Menampilkan {{ $surat_jalan_customers->firstItem() ?? 0 }} sampai {{ $surat_jalan_customers->lastItem() ?? 0 }} dari {{ $surat_jalan_customers->total() }} data</p>
              </div>
              <div class="col-md-6">{{ $surat_jalan_customers->appends(request()->query())->links() }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <div class="modal fade" id="modal-gabungan" tabindex="-1" role="dialog" aria-labelledby="modal-gabungan-title" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modal-gabungan-title"><i class="fas fa-layer-group text-primary"></i> Cetak Gabungan Surat Jalan</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <p class="small text-muted mb-2">
            Centang surat jalan yang dikirim bersama. Semua barangnya dicetak jadi satu dengan satu QR
            (surat jalan bertanda <span class="badge badge-primary">QR</span>, dipilih otomatis).
            Saat pengiriman dikonfirmasi lewat QR itu, semua surat jalan yang dicentang ikut selesai dengan data penerima dan foto yang sama.
          </p>
          <div id="gabungan-body"></div>
          @php
            // Kunci sama dengan DOKUMEN_CETAK di controller; nilai kedua = ikut "Semua" (Cetak PDF Semua).
            $dokumenGabungan = [
              'bast' => ['BAST', true],
              'surat_jalan' => ['Surat Jalan', true],
              'data_siswa' => ['Data Siswa', true],
              'checklist_barang' => ['Checklist Barang', true],
              'surat_jalan_v2' => ['Surat Jalan V2', false],
              'checklist_barang_v2' => ['Checklist Barang V2', false],
            ];
          @endphp
          <div class="border-top pt-2 mt-2" id="gabungan-dokumen">
            <div class="small font-weight-bold mb-1">Dokumen yang dicetak</div>
            <div class="custom-control custom-checkbox mb-1">
              <input type="checkbox" class="custom-control-input" id="gabungan-dokumen-semua" checked>
              <label class="custom-control-label" for="gabungan-dokumen-semua">
                <strong>Semua</strong> <span class="text-muted small">(BAST, Surat Jalan, Data Siswa, Checklist Barang)</span>
              </label>
            </div>
            <div class="d-flex flex-wrap" style="gap:.25rem 1.5rem;">
              @foreach ($dokumenGabungan as $kunci => [$label, $ikutSemua])
                <div class="custom-control custom-checkbox">
                  <input type="checkbox" class="custom-control-input gabungan-dokumen" id="gabungan-dokumen-{{ $kunci }}"
                    value="{{ $kunci }}" data-semua="{{ $ikutSemua ? 1 : 0 }}" @checked($ikutSemua)>
                  <label class="custom-control-label" for="gabungan-dokumen-{{ $kunci }}">{{ $label }}</label>
                </div>
              @endforeach
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-primary btn-sm" id="btn-gabungan-cetak" disabled><i class="fas fa-print"></i> Simpan &amp; Cetak</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modal-status-sorting" tabindex="-1" role="dialog" aria-labelledby="modal-status-sorting-title" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <h5 class="modal-title" id="modal-status-sorting-title"><i class="fas fa-tasks text-primary"></i> Status Sorting</h5>
            <div class="small text-muted" id="status-sorting-sub"></div>
          </div>
          <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body" id="status-sorting-body"></div>
        <div class="modal-footer justify-content-between">
          <span class="small text-muted"><i class="fas fa-info-circle"></i> Dihitung per barang dan ukuran, dari Sorting Barang yang sudah diverifikasi.</span>
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  </div>
@endsection

@push('css')
<style>.dropdown-menu{font-size:.9rem;z-index:1050!important}.dropdown-item{padding:.5rem 1rem;cursor:pointer}.dropdown-item:hover{background:#f8f9fa}.dropdown-item i{width:20px;margin-right:5px}.card-primary.card-outline{border-top:3px solid #007bff}.table-responsive,.card-body{overflow:visible!important}</style>
<style>
  /* Menu Aksi dibatasi 3 baris; item berikutnya mengalir ke kolom di sampingnya supaya menu tidak terlalu tinggi. */
  .sj-aksi-menu.show{display:grid;grid-template-rows:repeat(3,auto);grid-auto-flow:column;grid-auto-columns:max-content}
  .sj-aksi-menu .dropdown-divider{display:none}
  /* Di layar sempit menu kembali satu kolom agar tidak melebar keluar layar. */
  @media (max-width:767.98px){
    .sj-aksi-menu.show{display:block;max-height:70vh;overflow-y:auto}
    .sj-aksi-menu .dropdown-divider{display:block}
  }
</style>
<style>
  /* Status Sorting: badge di tabel membuka pop-up; rincian per barang bisa digulir dengan judul kolom menempel. */
  .btn-status-sorting{cursor:pointer;white-space:nowrap}
  .btn-status-sorting:hover{filter:brightness(.92)}
  .callout.callout-orange{border-left-color:#e8590c}
  #modal-status-sorting .info-box{min-height:76px;margin-bottom:.75rem}
  #modal-status-sorting .info-box-number{font-size:1.3rem}
  .status-sorting-legend .sw{display:inline-block;width:.75rem;height:.75rem;border-radius:.15rem;margin-right:.3rem;vertical-align:-.05rem}
  .status-sorting-legend .sw-kosong{background:#e9ecef;box-shadow:inset 0 0 0 1px #ced4da}
  .status-sorting-rincian{max-height:300px;overflow:auto;border:1px solid #dee2e6;border-radius:.25rem}
  .status-sorting-rincian table{margin-bottom:0;border-collapse:separate;border-spacing:0}
  .status-sorting-rincian th,.status-sorting-rincian td{border-top:0;border-bottom:1px solid #dee2e6}
  .status-sorting-rincian th+th,.status-sorting-rincian td+td{border-left:1px solid #dee2e6}
  .status-sorting-rincian thead th{position:sticky;top:0;z-index:1;background:#e9ecef}
  .status-sorting-rincian tfoot th{position:sticky;bottom:0;background:#f8f9fa;border-top:2px solid #dee2e6;border-bottom:0}
  .status-sorting-rincian tr.baris-selisih td{background:#fff4e6}
  .status-sorting-riwayat{overflow-x:auto}
</style>
@endpush

@push('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
  const perPage = document.querySelector('select[name="per_page"]'); if(perPage){ perPage.addEventListener('change', function(){ this.closest('form').submit(); }); }

  async function postAction(action){
    const tokenMeta=document.querySelector('meta[name="csrf-token"]'); const tokenInput=document.querySelector('input[name="_token"]'); const token=tokenMeta?tokenMeta.getAttribute('content'):(tokenInput?tokenInput.value:'');
    const res=await fetch(action,{method:'POST', headers:{'X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':token,'Accept':'application/json'}});
    const type=res.headers.get('Content-Type')||''; const ok=res.ok; const data= type.includes('application/json') ? (await res.json().catch(()=>({}))) : {};
    if(!ok){ throw new Error((data&&data.message)?data.message:'Aksi gagal'); }
    return data;
  }
  document.addEventListener('click', async function(e){
    const del = e.target.closest('.btn-delete');
    if(del){
      const id=del.dataset.id, name=del.dataset.name, action=del.dataset.action, row=document.getElementById('row-'+id);
      const confirm = await Swal.fire({ title:'Konfirmasi Hapus', html:`Hapus Surat Jalan:<br><strong>${name}</strong>?`, icon:'warning', showCancelButton:true, confirmButtonColor:'#d33', cancelButtonColor:'#3085d6', confirmButtonText:'<i class="fas fa-trash"></i> Ya, Hapus!', cancelButtonText:'<i class="fas fa-times"></i> Batal', reverseButtons:true, focusCancel:true });
      if(!confirm.isConfirmed) return; Swal.fire({ title:'Menghapus...', text:'Mohon tunggu sebentar', allowOutsideClick:false, allowEscapeKey:false, didOpen:()=>Swal.showLoading() });
      try{
        const tokenMeta=document.querySelector('meta[name="csrf-token"]'); const token=tokenMeta?tokenMeta.getAttribute('content'):'';
        const res=await fetch(action,{method:'POST', headers:{'X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':token,'Accept':'application/json'}, body:new URLSearchParams({'_method':'DELETE'})});
        const type=res.headers.get('Content-Type')||''; if(res.ok){ if(type.includes('application/json')){ const data=await res.json().catch(()=>({})); if(data&&data.success){ if(row){ row.style.transition='opacity .2s ease'; row.style.opacity='0'; setTimeout(()=>row.remove(),220);} Swal.fire({icon:'success', title:'Berhasil', text:data.message||'Surat Jalan berhasil dihapus', timer:1600, showConfirmButton:false}); return; } else { Swal.fire({icon:'error', title:'Gagal', text:(data&&data.message)?data.message:'Gagal menghapus Surat Jalan.', showConfirmButton:true}); return; } } else { Swal.close(); location.reload(); return; } } else { let err='Gagal menghapus Surat Jalan.'; if(type.includes('application/json')){ const data=await res.json().catch(()=>({})); if(data&&data.message) err=data.message; } Swal.fire({icon:'error', title:'Gagal', text:err, showConfirmButton:true}); }
      }catch(e){ Swal.fire({icon:'error', title:'Error', text:(e&&e.message)?e.message:'Terjadi kesalahan tak terduga.', showConfirmButton:true}); }
      return;
    }
    const ver = e.target.closest('.btn-verify');
    if(ver){
      const nomor=ver.dataset.nomor||'-', action=ver.dataset.action; Swal.fire({ title:'Verifikasi', html:`Verifikasi Surat Jalan <strong>${nomor}</strong>?`, icon:'question', showCancelButton:true, confirmButtonText:'Ya, Verifikasi', cancelButtonText:'Batal' }).then(async (c)=>{
        if(!c.isConfirmed) return; Swal.fire({title:'Memverifikasi...', allowOutsideClick:false, allowEscapeKey:false, didOpen:()=>Swal.showLoading()});
        try{ await postAction(action); Swal.fire({icon:'success', title:'Berhasil', text:'Berhasil diverifikasi', timer:1200, showConfirmButton:false}); setTimeout(()=>location.reload(), 900); }catch(e){ Swal.fire({icon:'error', title:'Gagal', text:e.message||'Gagal verifikasi'}); }
      });
      return;
    }
    const unver = e.target.closest('.btn-unverify');
    if(unver){
      const nomor=unver.dataset.nomor||'-', action=unver.dataset.action; Swal.fire({ title:'Batalkan Verifikasi', html:`Batalkan verifikasi Surat Jalan <strong>${nomor}</strong>?`, icon:'warning', showCancelButton:true, confirmButtonText:'Ya, Batalkan', cancelButtonText:'Batal' }).then(async (c)=>{
        if(!c.isConfirmed) return; Swal.fire({title:'Membatalkan...', allowOutsideClick:false, allowEscapeKey:false, didOpen:()=>Swal.showLoading()});
        try{ await postAction(action); Swal.fire({icon:'success', title:'Berhasil', text:'Verifikasi dibatalkan', timer:1200, showConfirmButton:false}); setTimeout(()=>location.reload(), 900); }catch(e){ Swal.fire({icon:'error', title:'Gagal', text:e.message||'Gagal batalkan verifikasi'}); }
      });
      return;
    }
  });
});
</script>
<script>
// Cetak Gabungan: centang surat jalan satu order & sekolah yang dikirim bersama. Pemilik QR (induk) dipilih otomatis.
document.addEventListener('DOMContentLoaded', function(){
  const modal = $('#modal-gabungan');
  const body = document.getElementById('gabungan-body');
  const btnCetak = document.getElementById('btn-gabungan-cetak');
  // cetakUlang: induk gabungan yang sudah diterima; susunannya terkunci, tinggal dicetak ulang.
  let data = null, terpilih = new Set(), cetakUlang = null;

  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const baris = (id) => data.surat_jalans.find((row) => row.id === id);
  // Surat jalan yang dicentang, urut tanggal (urutan dari server).
  const dipilih = () => data.surat_jalans.filter((row) => terpilih.has(row.id));

  // Gabungan lama yang ikut tercentang. Paling banyak satu, karena surat jalan dari gabungan lain dikunci.
  function kelompokTerpilih(){
    const ids = [...new Set(dipilih().map((row) => row.kelompok_id).filter(Boolean))];
    return ids.length === 1 ? ids[0] : null;
  }

  // Pemilik QR: QR gabungan lama tetap dipakai supaya kertas yang sudah tercetak tetap berlaku;
  // kalau belum pernah digabung, surat jalan tertua yang dicentang.
  function indukOtomatis(){
    const rows = dipilih();
    if (!rows.length) return null;
    const kelompok = kelompokTerpilih();
    if (kelompok) return rows.find((row) => row.id === kelompok) || rows.find((row) => row.kelompok_id === kelompok);
    return rows[0];
  }

  // Pilihan dokumen: "Semua" = BAST, Surat Jalan, Data Siswa, Checklist Barang (sama dengan Cetak PDF Semua).
  const pilihanDokumen = document.getElementById('gabungan-dokumen');
  const centangSemua = document.getElementById('gabungan-dokumen-semua');
  const kotakDokumen = () => Array.from(pilihanDokumen.querySelectorAll('.gabungan-dokumen'));
  const dokumenDipilih = () => kotakDokumen().filter((kotak) => kotak.checked).map((kotak) => kotak.value);
  function urlCetak(dasar){
    const url = new URL(dasar, window.location.origin);
    dokumenDipilih().forEach((kunci) => url.searchParams.append('dokumen[]', kunci));
    return url.toString();
  }

  function perbaruiTombol(){
    const jumlah = data ? terpilih.size : 0;
    const adaDokumen = dokumenDipilih().length > 0;
    btnCetak.disabled = !data || jumlah === 0 || !adaDokumen;
    if (!adaDokumen) {
      btnCetak.innerHTML = '<i class="fas fa-print"></i> Pilih dokumen dulu';
    } else if (cetakUlang) {
      btnCetak.innerHTML = '<i class="fas fa-print"></i> Cetak Ulang';
    } else if (jumlah === 0) {
      btnCetak.innerHTML = '<i class="fas fa-print"></i> Pilih surat jalan dulu';
    } else if (jumlah === 1) {
      btnCetak.innerHTML = '<i class="fas fa-print"></i> Cetak (1 SJ)';
    } else {
      btnCetak.innerHTML = `<i class="fas fa-print"></i> Simpan &amp; Cetak (${jumlah} SJ)`;
    }
  }

  pilihanDokumen.addEventListener('change', function(e){
    if (e.target === centangSemua) {
      kotakDokumen().filter((kotak) => kotak.dataset.semua === '1').forEach((kotak) => { kotak.checked = centangSemua.checked; });
    } else {
      centangSemua.checked = kotakDokumen().filter((kotak) => kotak.dataset.semua === '1').every((kotak) => kotak.checked);
    }
    perbaruiTombol();
  });

  // Alasan surat jalan tidak bisa dicentang (sama dengan aturan di server).
  // Yang belum diverifikasi tetap boleh dipilih; verifikasi baru wajib saat pengiriman dikonfirmasi.
  function alasanTidakBisaDipilih(row, kelompok){
    if (row.is_terima) return 'Sudah selesai';
    if (!terpilih.has(row.id) && row.kelompok_id && kelompok && row.kelompok_id !== kelompok) return 'Ikut gabungan ' + (row.kelompok_nomor || '');
    return '';
  }

  // Centangan awal saat pop-up dibuka.
  function siapkanPilihan(){
    const dibuka = baris(data.dibuka_id);
    const indukLama = dibuka && dibuka.kelompok_id ? baris(dibuka.kelompok_id) : null;
    if (indukLama && indukLama.is_terima) {
      cetakUlang = indukLama;
      terpilih = new Set(data.surat_jalans.filter((row) => row.kelompok_id === indukLama.id).map((row) => row.id));
      return;
    }
    cetakUlang = null;
    const anggota = (data.anggota_ids || []).map((id) => parseInt(id, 10));
    if (anggota.length) {
      // Sudah pernah digabung: tampilkan susunan yang tersimpan.
      terpilih = new Set([parseInt(data.induk_id, 10), ...anggota]);
    } else {
      // Belum digabung: centang semua yang bisa, karena biasanya semuanya dikirim bersama.
      terpilih = new Set(data.surat_jalans
        .filter((row) => !row.is_terima && !row.kelompok_id)
        .map((row) => row.id));
    }
  }

  const lencanaKategori = (daftar) => (daftar || [])
    .map((k) => `<span class="badge badge-light border font-weight-normal">${esc(k.nama)} ${esc(k.qty)}</span>`)
    .join(' ');

  // Isi surat jalan: tiap sorting (pengeluaran) dengan kategori barangnya.
  function rincianSorting(row){
    const sortings = row.sortings || [];
    if (!sortings.length) return '<span class="text-muted">Tidak ada data sorting.</span>';
    return sortings.map((s) => `<div class="gabungan-sorting">
        <span class="text-muted">${esc(s.nomor)} &middot; ${esc(s.jumlah_koli)} koli:</span>
        ${lencanaKategori(s.kategori) || '<span class="text-muted">-</span>'}
      </div>`).join('');
  }

  function render(){
    if (!cetakUlang) {
      // Yang sudah selesai tidak pernah ikut tercentang.
      data.surat_jalans.forEach((row) => { if (row.is_terima) terpilih.delete(row.id); });
    }
    const kelompok = kelompokTerpilih();
    const induk = cetakUlang || indukOtomatis();

    const rows = data.surat_jalans.map((row) => {
      const ikutCetakUlang = cetakUlang && row.kelompok_id === cetakUlang.id;
      const alasan = ikutCetakUlang ? '' : alasanTidakBisaDipilih(row, kelompok);
      const bisaDipilih = !cetakUlang && alasan === '';
      const checked = terpilih.has(row.id);
      const isInduk = induk && row.id === induk.id;
      const kelas = isInduk ? 'table-primary' : '';
      return `<tr class="${kelas}">
        <td class="text-center align-middle" rowspan="2"><input type="checkbox" class="gabungan-pilih" value="${row.id}" ${checked ? 'checked' : ''} ${bisaDipilih ? '' : 'disabled'}></td>
        <td><strong>${esc(row.nomor)}</strong>${isInduk ? ' <span class="badge badge-primary gabungan-qr" title="QR surat jalan ini yang dicetak">QR</span>' : ''}</td>
        <td>${esc(row.tanggal_text)}</td>
        <td class="text-right">${esc(row.jumlah_koli)}</td>
        <td>${esc(row.status_label)}</td>
        <td class="small">${alasan
          ? `<span class="text-muted">${esc(alasan)}</span>`
          : (!row.is_verified && !row.is_terima ? '<span class="text-warning">Verifikasi sebelum dikirim</span>' : '')}</td>
      </tr>
      <tr class="${kelas} gabungan-rincian" data-sj="${row.id}">
        <td colspan="5" class="small pt-0" style="border-top:0">${rincianSorting(row)}</td>
      </tr>`;
    }).join('');

    // Urutan cetak sama dengan di server: induk dulu, lalu yang lain urut tanggal.
    const urutCetak = induk ? [induk, ...dipilih().filter((row) => row.id !== induk.id)] : [];
    const totalKoli = urutCetak.reduce((sum, row) => sum + (parseInt(row.jumlah_koli, 10) || 0), 0);
    const totalKategori = {};
    urutCetak.forEach((row) => (row.kategori || []).forEach((k) => {
      totalKategori[k.nama] = (totalKategori[k.nama] || 0) + (parseInt(k.qty, 10) || 0);
    }));
    const ringkasanKategori = Object.keys(totalKategori).sort()
      .map((nama) => ({nama: nama, qty: totalKategori[nama]}));
    const belumVerifikasi = cetakUlang ? [] : urutCetak.filter((row) => !row.is_verified);

    body.innerHTML = `<div class="table-responsive"><table class="table table-sm table-bordered mb-2">
        <thead class="thead-light"><tr>
          <th class="text-center" style="width:60px">Pilih</th>
          <th>Nomor SJ</th><th>Tanggal</th><th class="text-right">Koli</th><th>Status</th><th>Keterangan</th>
        </tr></thead><tbody>${rows}</tbody></table></div>
      ${cetakUlang ? '<div class="small text-info mb-1">Gabungan ini sudah diterima, susunannya tidak bisa diubah. Tinggal cetak ulang.</div>' : ''}
      <div class="small" id="gabungan-ringkasan">${urutCetak.length
        ? `Dicetak: <strong>${esc(urutCetak.map((row) => row.nomor).join(' + '))}</strong> &middot; QR: <strong>${esc(induk.nomor)}</strong> &middot; Total koli: <strong>${totalKoli}</strong>`
        : '<span class="text-muted">Belum ada surat jalan yang dicentang.</span>'}</div>
      <div class="small mt-1" id="gabungan-ringkasan-kategori">Kategori: ${lencanaKategori(ringkasanKategori) || '<span class="text-muted">-</span>'}</div>
      ${belumVerifikasi.length ? `<div class="alert alert-warning small py-1 px-2 mt-2 mb-0" id="gabungan-peringatan-verifikasi">
        <i class="fas fa-exclamation-triangle"></i> <strong>${esc(belumVerifikasi.map((row) => row.nomor).join(', '))}</strong> belum diverifikasi.
        Boleh dicetak sekarang, tapi kurir baru bisa konfirmasi pengiriman setelah semuanya diverifikasi.
      </div>` : ''}`;

    perbaruiTombol();
  }

  body.addEventListener('change', function(e){
    if (!e.target.classList.contains('gabungan-pilih')) return;
    const id = parseInt(e.target.value, 10);
    if (e.target.checked) terpilih.add(id); else terpilih.delete(id);
    render();
  });

  document.addEventListener('click', async function(e){
    const btn = e.target.closest('.btn-gabungan');
    if (!btn) return;
    data = null; terpilih = new Set(); cetakUlang = null;
    btnCetak.disabled = true;
    body.innerHTML = '<div class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i> Memuat surat jalan...</div>';
    modal.modal('show');
    try {
      const res = await fetch(btn.dataset.url, {headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}});
      if (res.status === 401) { location.reload(); return; }
      if (!res.ok) throw new Error('Gagal memuat data surat jalan.');
      data = await res.json();
      siapkanPilihan();
      render();
    } catch (err) {
      body.innerHTML = `<div class="alert alert-danger mb-0">${esc(err.message || 'Gagal memuat data surat jalan.')}</div>`;
    }
  });

  async function kirimGabungan(url, anggotaIds, ulang){
    const tokenMeta = document.querySelector('meta[name="csrf-token"]');
    const params = new URLSearchParams();
    anggotaIds.forEach((id) => params.append('anggota_ids[]', id));
    const res = await fetch(url, {
      method: 'POST',
      headers: {'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': tokenMeta ? tokenMeta.getAttribute('content') : '', 'Accept': 'application/json'},
      body: params,
    });
    const hasil = await res.json().catch(() => ({}));
    // Token CSRF kedaluwarsa: server mengirim token baru, kirim ulang sekali tanpa mengganggu pengguna.
    if (res.status === 409 && hasil.csrf_expired && hasil.token && !ulang) {
      if (tokenMeta) tokenMeta.setAttribute('content', hasil.token);
      return kirimGabungan(url, anggotaIds, true);
    }
    if (res.status === 401) { location.reload(); throw new Error('Sesi berakhir, halaman dimuat ulang.'); }
    if (!res.ok || !hasil.ok) {
      const daftar = (hasil.errors || []).map((pesan) => `<li>${esc(pesan)}</li>`).join('');
      const error = new Error(hasil.message || 'Gabungan gagal disimpan.');
      error.html = daftar ? `<ul class="text-left mb-0">${daftar}</ul>` : '';
      throw error;
    }
    return hasil;
  }

  btnCetak.addEventListener('click', async function(){
    if (!data || terpilih.size === 0 || dokumenDipilih().length === 0) return;
    if (cetakUlang) {
      window.open(urlCetak(cetakUlang.cetak_url), '_blank');
      modal.modal('hide');
      return;
    }
    const induk = indukOtomatis();
    const anggota = dipilih().filter((row) => row.id !== induk.id).map((row) => row.id);
    // Jendela dibuka sekarang (masih dalam klik) supaya tidak diblokir browser; alamatnya diisi setelah tersimpan.
    const jendela = window.open('', '_blank');
    btnCetak.disabled = true;
    try {
      const hasil = await kirimGabungan(induk.simpan_url, anggota, false);
      const alamatCetak = urlCetak(hasil.print_url);
      if (jendela) jendela.location = alamatCetak; else window.open(alamatCetak, '_blank');
      modal.modal('hide');
      Swal.fire({icon: 'success', title: 'Berhasil', text: hasil.message, timer: 1800, showConfirmButton: false});
      setTimeout(() => location.reload(), 1800);
    } catch (err) {
      if (jendela) jendela.close();
      btnCetak.disabled = false;
      Swal.fire({icon: 'error', title: err.message || 'Gagal', html: err.html || ''});
    }
  });
});
</script>
<script>
// Status Sorting: pop-up qty order, sudah disortir, dan jadi surat jalan untuk order milik surat jalan yang diklik.
document.addEventListener('DOMContentLoaded', function(){
  const modal = $('#modal-status-sorting');
  const body = document.getElementById('status-sorting-body');
  const sub = document.getElementById('status-sorting-sub');
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const angka = (n) => Number(n || 0).toLocaleString('id-ID');
  const persen = (a, b) => (b > 0 ? Math.floor(a / b * 100) : 0);
  const tautan = (teks, url) => url ? `<a href="${esc(url)}" target="_blank" rel="noopener">${esc(teks)}</a>` : esc(teks);
  const CALLOUT = {belum: 'callout-danger', sedang: 'callout-orange', selesai: 'callout-success'};

  function penjelasan(d){
    const t = d.total;
    const belumSj = Math.max(t.sortir - t.sj, 0);
    if (d.status === 'belum') {
      return `Belum ada barang yang disortir untuk order ini. Semua <strong>${angka(t.order)} pcs</strong> masih menunggu sorting.`;
    }
    const kalimat = [];
    if (d.status === 'selesai') {
      kalimat.push(`Semua ${angka(t.order)} pcs sudah disortir sesuai order.`);
      kalimat.push(belumSj > 0 ? `Tinggal <strong>${angka(belumSj)} pcs</strong> yang belum dibuatkan surat jalan.` : 'Semuanya sudah masuk surat jalan.');
      return kalimat.join(' ');
    }
    if (t.kurang > 0) kalimat.push(`Masih ada <strong>${angka(t.kurang)} pcs</strong> dari ${angka(t.barang_kurang)} barang yang belum disortir.`);
    if (t.lebih > 0) kalimat.push(`Ada <strong>${angka(t.lebih)} pcs</strong> yang disortir melebihi order atau tidak ada di order. Cek lagi data sortingnya.`);
    if (belumSj > 0) kalimat.push(`Sebanyak ${angka(belumSj)} pcs sudah disortir tapi belum dibuatkan surat jalan.`);
    return kalimat.join(' ');
  }

  function kotakAngka(ikon, warna, judul, nilai, keterangan){
    return `<div class="col-md-4"><div class="info-box">
        <span class="info-box-icon ${warna}"><i class="${ikon}"></i></span>
        <div class="info-box-content">
          <span class="info-box-text">${judul}</span>
          <span class="info-box-number">${angka(nilai)} <small class="text-muted font-weight-normal">pcs</small></span>
          <span class="small text-muted">${keterangan}</span>
        </div>
      </div></div>`;
  }

  // Kolom terakhir rincian: kurang (merah), lebih dari order, atau klop.
  function kolomSelisih(item){
    if (item.kurang > 0) return `<span class="text-danger font-weight-bold">${angka(item.kurang)}</span>`;
    if (item.lebih > 0) return `<span class="badge badge-danger">Lebih ${angka(item.lebih)}</span>`;
    return '<span class="text-success font-weight-bold text-nowrap"><i class="fas fa-check"></i> Klop</span>';
  }

  function kolomSuratJalan(sorting){
    if (!sorting.is_verified) return '<span class="badge badge-secondary">Sorting belum diverifikasi</span>';
    if (!sorting.surat_jalans.length) return '<span class="badge badge-light border">Belum dibuat surat jalan</span>';
    return sorting.surat_jalans.map((sj) => `${tautan(sj.nomor, sj.url)} <span class="small text-muted">&middot; ${esc(sj.status_label)}</span>`
      + (sj.ini ? ' <span class="badge badge-primary">SJ ini</span>' : '')).join('<br>');
  }

  function render(d){
    const t = d.total;
    const belumSj = Math.max(t.sortir - t.sj, 0);
    const skala = Math.max(t.order, t.sortir);
    const selisih = d.items.filter((item) => item.kurang > 0 || item.lebih > 0 || !item.di_order);
    const bisaDisaring = selisih.length > 0 && selisih.length < d.items.length;
    const dihitung = d.sortings.filter((sorting) => sorting.is_verified);

    sub.innerHTML = `<strong>${tautan(d.order.nomor, d.order.url)}</strong> &middot; ${esc(d.order.sekolah)}`
      + (d.dibuka_dari ? ` &middot; dibuka dari ${esc(d.dibuka_dari)}` : '');

    const barisBarang = d.items.map((item) => {
      const klop = item.kurang === 0 && item.lebih === 0 && item.di_order;
      return `<tr class="${klop ? 'baris-klop' : 'baris-selisih'}">
        <td>${esc(item.nama)}${item.di_order ? '' : ' <span class="small text-danger">(tidak ada di order)</span>'}</td>
        <td class="text-right">${angka(item.order)}</td>
        <td class="text-right">${angka(item.sortir)}</td>
        <td class="text-right">${angka(item.sj)}</td>
        <td class="text-right">${kolomSelisih(item)}</td>
      </tr>`;
    }).join('') || '<tr><td colspan="5" class="text-center text-muted">Order ini belum punya barang.</td></tr>';

    const barisSorting = d.sortings.map((sorting) => `<tr class="${sorting.is_verified ? '' : 'text-muted'}">
        <td>${tautan(sorting.nomor, sorting.url)}</td>
        <td>${esc(sorting.tanggal_text)}</td>
        <td class="text-right">${angka(sorting.jumlah_koli)}</td>
        <td class="text-right">${angka(sorting.qty)}${sorting.is_verified ? '' : '<div class="small">tidak dihitung</div>'}</td>
        <td>${kolomSuratJalan(sorting)}</td>
      </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted">Belum ada sorting untuk order ini.</td></tr>';

    body.innerHTML = `
      <div class="callout ${CALLOUT[d.status] || ''}">
        <span class="badge ${esc(d.badge)}">${esc(d.label)}</span>
        <p class="mb-0 mt-2">${penjelasan(d)}</p>
      </div>
      <div class="row">
        ${kotakAngka('far fa-clipboard', 'bg-secondary', 'Qty Order', t.order, `${angka(t.barang)} barang`)}
        ${kotakAngka('far fa-share-square', 'bg-info', 'Sudah Disortir', t.sortir, `${persen(t.sortir, t.order)}% dari order`)}
        ${kotakAngka('far fa-file-alt', 'bg-primary', 'Jadi Surat Jalan', t.sj, `${persen(t.sj, t.order)}% dari order &middot; ${angka(t.jumlah_sj)} SJ`)}
      </div>
      <div class="progress" style="height:.8rem">
        <div class="progress-bar bg-primary" style="width:${skala ? t.sj / skala * 100 : 0}%"></div>
        <div class="progress-bar bg-info" style="width:${skala ? belumSj / skala * 100 : 0}%"></div>
      </div>
      <div class="status-sorting-legend small d-flex flex-wrap mt-1" style="gap:.25rem 1.25rem;">
        <span><span class="sw bg-primary"></span>Jadi surat jalan <strong>${angka(t.sj)}</strong></span>
        <span><span class="sw bg-info"></span>Disortir, belum jadi surat jalan <strong>${angka(belumSj)}</strong></span>
        <span><span class="sw sw-kosong"></span>Belum disortir <strong>${angka(t.kurang)}</strong></span>
      </div>

      <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 mb-2" style="gap:.5rem;">
        <h6 class="mb-0 font-weight-bold"><i class="fas fa-list-ul text-muted"></i> Rincian per Barang</h6>
        ${bisaDisaring ? `<div class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="status-sorting-saring" checked>
            <label class="custom-control-label small" for="status-sorting-saring">Hanya yang belum klop (${angka(selisih.length)} barang)</label>
          </div>` : (selisih.length === 0 && d.items.length ? '<span class="small text-success font-weight-bold"><i class="fas fa-check-circle"></i> Semua barang klop</span>' : '')}
      </div>
      <div class="status-sorting-rincian">
        <table class="table table-sm">
          <thead><tr><th>Barang</th><th class="text-right">Order</th><th class="text-right">Disortir</th><th class="text-right">Jadi SJ</th><th class="text-right">Belum Disortir</th></tr></thead>
          <tbody>${barisBarang}</tbody>
          <tfoot><tr><th>Total</th><th class="text-right">${angka(t.order)}</th><th class="text-right">${angka(t.sortir)}</th><th class="text-right">${angka(t.sj)}</th><th class="text-right">${angka(t.kurang)}</th></tr></tfoot>
        </table>
      </div>

      <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 mb-2" style="gap:.5rem;">
        <h6 class="mb-0 font-weight-bold"><i class="far fa-share-square text-muted"></i> Riwayat Sorting Barang</h6>
        <span class="small text-muted">${angka(d.sortings.length)} sorting</span>
      </div>
      <div class="status-sorting-riwayat">
        <table class="table table-sm table-bordered mb-0">
          <thead class="thead-light"><tr><th>No. Sorting</th><th>Tanggal</th><th class="text-right">Koli</th><th class="text-right">Qty</th><th>Surat Jalan</th></tr></thead>
          <tbody>${barisSorting}</tbody>
          ${dihitung.length ? `<tfoot><tr><th colspan="2">Total dihitung</th>
            <th class="text-right">${angka(dihitung.reduce((jumlah, sorting) => jumlah + sorting.jumlah_koli, 0))}</th>
            <th class="text-right">${angka(dihitung.reduce((jumlah, sorting) => jumlah + sorting.qty, 0))}</th><th></th></tr></tfoot>` : ''}
        </table>
      </div>`;

    terapkanSaringan();
  }

  // "Hanya yang belum klop": sembunyikan barang yang sudah klop.
  function terapkanSaringan(){
    const saring = document.getElementById('status-sorting-saring');
    body.querySelectorAll('tr.baris-klop').forEach((tr) => tr.classList.toggle('d-none', !!(saring && saring.checked)));
  }

  body.addEventListener('change', function(e){
    if (e.target.id === 'status-sorting-saring') terapkanSaringan();
  });

  document.addEventListener('click', async function(e){
    const btn = e.target.closest('.btn-status-sorting');
    if (!btn) return;
    sub.textContent = '';
    body.innerHTML = '<div class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i> Memuat status sorting...</div>';
    modal.modal('show');
    try {
      const res = await fetch(btn.dataset.url, {headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}});
      if (res.status === 401) { location.reload(); return; }
      const data = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(data.message || 'Gagal memuat status sorting.');
      render(data);
    } catch (err) {
      body.innerHTML = `<div class="alert alert-danger mb-0">${esc(err.message || 'Gagal memuat status sorting.')}</div>`;
    }
  });
});
</script>
@endpush
