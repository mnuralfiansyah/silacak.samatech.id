@extends('layouts.app')

@section('title', 'Laporan PO Vendor vs Receiving')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-clipboard-check text-primary"></i> Laporan PO vs Receiving</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item active">Laporan PO vs Receiving</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary card-outline">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-filter"></i> Filter</h3></div>
                <div class="card-body">
                    <form method="GET" action="{{ route('reports.purchase_order_receiving') }}">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Cari (Nomor / Vendor)</label>
                                    <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="Nomor PO atau Nama Vendor">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Tanggal Dari</label>
                                    <input type="date" class="form-control" name="tanggal_from" value="{{ request('tanggal_from') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Tanggal Sampai</label>
                                    <input type="date" class="form-control" name="tanggal_to" value="{{ request('tanggal_to') }}">
                                </div>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <div class="btn-group">
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Cari</button>
                                    <a href="{{ route('reports.purchase_order_receiving') }}" class="btn btn-default"><i class="fas fa-redo"></i></a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list"></i> Ringkasan PO</h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 140px">Nomor</th>
                                    <th style="width: 120px">Tanggal</th>
                                    <th>Vendor</th>
                                    <th class="text-right" style="width: 120px">Qty PO</th>
                                    <th class="text-right" style="width: 140px">Qty Diterima</th>
                                    <th class="text-right" style="width: 140px">Sisa</th>
                                    <th style="width: 90px" class="text-center">Detail</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pos as $po)
                                    @php
                                        $ordered = (int)($po->ordered_qty ?? 0);
                                        $received = (int)($po->received_qty ?? 0);
                                        $remaining = max($ordered - $received, 0);
                                    @endphp
                                    <tr>
                                        <td><span class="text-monospace">{{ $po->nomor }}</span></td>
                                        <td>{{ optional($po->tanggal)->format('Y-m-d') }}</td>
                                        <td>{{ $po->nama_vendor ?? ($po->vendor->nama_vendor ?? '-') }}</td>
                                        <td class="text-right">{{ number_format($ordered) }}</td>
                                        <td class="text-right">{{ number_format($received) }}</td>
                                        <td class="text-right">{{ number_format($remaining) }}</td>
                                        <td class="text-center">
                                            <a href="{{ route('reports.purchase_order_receiving.show', $po->id) }}" class="btn btn-xs btn-info"><i class="fas fa-eye"></i></a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">Tidak ada data</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer clearfix">
                    {{ $pos->links() }}
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

