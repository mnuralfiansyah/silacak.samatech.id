@extends('layouts.app')

@section('title', 'Detail PO vs Receiving')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-file-alt text-primary"></i> Detail PO #{{ $po->nomor }}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('reports.purchase_order_receiving') }}">Laporan PO vs Receiving</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card card-info">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-info-circle"></i> Informasi PO</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3"><strong>Nomor</strong><br><span class="text-monospace">{{ $po->nomor }}</span></div>
                                <div class="col-md-3"><strong>Tanggal</strong><br>{{ optional($po->tanggal)->format('Y-m-d') }}</div>
                                <div class="col-md-6"><strong>Vendor</strong><br>{{ $po->nama_vendor ?? ($po->vendor->nama_vendor ?? '-') }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-truck-loading"></i> Daftar Receiving</h3>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width: 140px">Nomor RCV</th>
                                            <th style="width: 120px">Tanggal</th>
                                            <th>Ekspedisi</th>
                                            <th class="text-right" style="width: 140px">Total Qty</th>
                                            <th class="text-center" style="width: 100px">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($receivings as $r)
                                            <tr>
                                                <td><span class="text-monospace">{{ $r->nomor }}</span></td>
                                                <td>{{ \Illuminate\Support\Carbon::parse($r->tanggal)->format('Y-m-d') }}</td>
                                                <td>{{ $r->nama_ekspedisi ?? '-' }}</td>
                                                <td class="text-right">{{ number_format($r->total_qty) }}</td>
                                                <td class="text-center">
                                                    <a class="btn btn-xs btn-primary" href="{{ route('receiving_barangs.show', $r->id) }}"><i class="fas fa-eye"></i></a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">Belum ada receiving untuk PO ini</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>
</div>
@endsection

