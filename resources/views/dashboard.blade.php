@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-chart-line text-primary"></i> Dashboard
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item active">Dashboard</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <!-- Top Cards -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3>12</h3>
                            <p>Stok Sekolah</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-school"></i>
                        </div>
                        <a href="#" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3>320</h3>
                            <p>Total Barang Proses Kirim</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-dolly"></i>
                        </div>
                        <a href="#" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3>280</h3>
                            <p>Total Barang</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <a href="#" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                    </div>
                </div>
            </div>

            <!-- Stok Barang Masuk -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-boxes"></i> Stok Barang Masuk
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped table-hover">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Nama Barang</th>
                                            <th class="text-center" width="30%">Jumlah</th>
                                            <th class="text-center" width="15%">Sisa PO</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>Tas Sekolah Anak</td>
                                            <td class="text-center">
                                                <div class="progress progress-sm">
                                                    <div class="progress-bar bg-primary" role="progressbar" style="width: 80%;" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                                80
                                            </td>
                                            <td class="text-center"><strong>20</strong></td>
                                        </tr>
                                        <tr>
                                            <td>Sepatu Olahraga</td>
                                            <td class="text-center">
                                                <div class="progress progress-sm">
                                                    <div class="progress-bar bg-primary" role="progressbar" style="width: 50%;" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                                50
                                            </td>
                                            <td class="text-center"><strong>10</strong></td>
                                        </tr>
                                        <tr>
                                            <td>Topi Seragam</td>
                                            <td class="text-center">
                                                <div class="progress progress-sm">
                                                    <div class="progress-bar bg-primary" role="progressbar" style="width: 90%;" aria-valuenow="90" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                                90
                                            </td>
                                            <td class="text-center"><strong>0</strong></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PO Proses Kirim -->
            <div class="row">
                <div class="col-12">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-truck"></i> PO Proses Kirim
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped table-hover">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Nama Customer/Sekolah</th>
                                            <th>Alamat</th>
                                            <th class="text-center" width="20%">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><strong>SLBN Samarinda Ulu</strong></td>
                                            <td>Jl. Soekarno</td>
                                            <td class="text-center">
                                                <span class="badge badge-warning">
                                                    <i class="fas fa-hourglass-half"></i> Proses Kirim
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>SLBN Balikpapan Timur</strong></td>
                                            <td>Jl. Gatot Subroto</td>
                                            <td class="text-center">
                                                <span class="badge badge-success">
                                                    <i class="fas fa-check-circle"></i> Diterima
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>SLBN Tenggarong</strong></td>
                                            <td>Jl. Ahmad Yani</td>
                                            <td class="text-center">
                                                <span class="badge badge-warning">
                                                    <i class="fas fa-hourglass-half"></i> Proses Kirim
                                                </span>
                                            </td>
                                        </tr>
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

@push('js')
<script>
    $(document).ready(function() {
        // Dashboard initialization code can go here
    });
</script>
@endpush