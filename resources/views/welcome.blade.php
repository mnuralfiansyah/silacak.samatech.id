@extends('layouts.app')

@section('title', 'Welcome')


@push('css')
    <style>
        /* Info Box Custom Styles */
        .info-box-custom-1 {
            background: linear-gradient(135deg, #67C3F3 0%, #5A98F2 100%);
            border-radius: 20px;
            border: none;
            box-shadow: 0 8px 24px rgba(90, 152, 242, 0.3);
        }

        .info-box-custom-2 {
            background: linear-gradient(135deg, #A78BFA 0%, #8B5CF6 100%);
            border-radius: 20px;
            border: none;
            box-shadow: 0 8px 24px rgba(139, 92, 246, 0.3);
        }

        .info-box-custom-3 {
            background: linear-gradient(135deg, #FCA5A5 0%, #F87171 100%);
            border-radius: 20px;
            border: none;
            box-shadow: 0 8px 24px rgba(248, 113, 113, 0.3);
        }

        .info-box-custom .info-box-icon {
            background: rgba(255, 255, 255, 0.3) !important;
            border-radius: 15px;
            backdrop-filter: blur(10px);
        }

        .info-box-custom .info-box-content {
            color: white;
        }

        /* Card Header Custom Styles */
        .card-header-custom-blue {
            background: linear-gradient(135deg, #67C3F3 0%, #5A98F2 100%) !important;
            border: none;
            border-radius: 15px 15px 0 0 !important;
            color: white !important;
            box-shadow: 0 4px 12px rgba(90, 152, 242, 0.2);
        }

        .card-header-custom-purple {
            background: linear-gradient(135deg, #A78BFA 0%, #8B5CF6 100%) !important;
            border: none;
            border-radius: 15px 15px 0 0 !important;
            color: white !important;
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.2);
        }

        .card-header-custom-coral {
            background: linear-gradient(135deg, #FCA5A5 0%, #F87171 100%) !important;
            border: none;
            border-radius: 15px 15px 0 0 !important;
            color: white !important;
            box-shadow: 0 4px 12px rgba(248, 113, 113, 0.2);
        }

        .card-custom {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .card-header-custom-blue .card-title,
        .card-header-custom-purple .card-title,
        .card-header-custom-coral .card-title {
            color: white !important;
            font-weight: 600;
        }
    </style>
@endpush
@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-7">
                        <h1 class="m-0">Dashboard</h1>

                    </div>
                    <div class="col-sm-5">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item active">Dashboard</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">

                <div class="row">
                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="info-box info-box-custom info-box-custom-1">
                            <span class="info-box-icon elevation-1">
                                <i class="fas fa-school text-white"></i>
                            </span>

                            <div class="info-box-content text-white">
                                <span class="info-box-text h5 mb-0">Sekolah</span>
                                <span class="info-box-number h2 mb-0">10</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="info-box info-box-custom info-box-custom-2">
                            <span class="info-box-icon elevation-1">
                                <i class="fas fa-shipping-fast text-white"></i>
                            </span>

                            <div class="info-box-content text-white">
                                <span class="info-box-text h5 mb-0">Dalam Pengiriman</span>
                                <span class="info-box-number h2 mb-0">1,250</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="info-box info-box-custom info-box-custom-3">
                            <span class="info-box-icon elevation-1">
                                <i class="fas fa-clipboard-check text-white"></i>
                            </span>

                            <div class="info-box-content text-white">
                                <span class="info-box-text h5 mb-0">Barang Sampai</span>
                                <span class="info-box-number h2 mb-0">85</span>
                            </div>
                        </div>
                    </div>
                </div>



                {{-- <div class="row">
                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3>10</h3>
                                <p>Sekolah</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-school"></i>
                            </div>
                            <a href="#" class="small-box-footer">
                                More info <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3>1,250</h3>
                                <p>Dalam Pengiriman</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-shipping-fast"></i>
                            </div>
                            <a href="#" class="small-box-footer">
                                More info <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3>85</h3>
                                <p>Barang Sampai</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-clipboard-check"></i>
                            </div>
                            <a href="#" class="small-box-footer">
                                More info <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                </div> --}}



                {{-- <div class="card">
                    <div class="card-body"> --}}
                {{-- <div class="row">
                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="info-box bg-gradient-info">
                            <span class="info-box-icon bg-white elevation-1">
                                <i class="fas fa-school text-info"></i>
                            </span>

                            <div class="info-box-content text-white">
                                <span class="info-box-text h5 mb-0">Sekolah</span>
                                <span class="info-box-number h2 mb-0">10</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="info-box bg-gradient-warning">
                            <span class="info-box-icon bg-white elevation-1">
                                <i class="fas fa-shipping-fast text-warning"></i>
                            </span>

                            <div class="info-box-content text-white">
                                <span class="info-box-text h5 mb-0">Dalam Pengiriman</span>
                                <span class="info-box-number h2 mb-0">1,250</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="info-box bg-gradient-success">
                            <span class="info-box-icon bg-white elevation-1">
                                <i class="fas fa-clipboard-check text-success"></i>
                            </span>

                            <div class="info-box-content text-white">
                                <span class="info-box-text h5 mb-0">Barang Sampai</span>
                                <span class="info-box-number h2 mb-0">85</span>
                            </div>
                        </div>
                    </div>
                </div> --}}
                {{-- </div>
                </div> --}}

                <div class="row">
                    <!-- PO ke Vendor -->
                    <div class="col-lg-12">
                        <div class="card card-custom">
                            <div class="card-header card-header-custom-blue">
                                <h3 class="card-title">
                                    <i class="fas fa-shopping-cart mr-1"></i>
                                    Proses Pengiriman ke Sekolah
                                </h3>

                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th style="width: 140px;">No. PO</th>
                                                <th>Nama Sekolah</th>
                                                <th>Alamat</th>
                                                <th class="text-right" style="width: 120px;">Qty</th>
                                                <th style="width: 130px;">Status</th>
                                       
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr class="table-warning">
                                                <td><strong>PO-2510-045</strong></td>
                                                <td>SDN 1 Surabaya</td>
                                                <td>Jl. Raya Darmo No. 15, Surabaya</td>
                                                <td class="text-right">1.200</td>
                                                <td>Proses Kirim</td>
                                                
                                            </tr>

                                            <tr class="table-warning">
                                                <td><strong>PO-2510-038</strong></td>
                                                <td>SMPN 5 Surabaya</td>
                                                <td>Jl. Gubeng Kertajaya No. 8, Surabaya</td>
                                                <td class="text-right">850</td>
                                                <td>Proses Kirim</td>
                                                
                                            </tr>

                                            <tr class="">
                                                <td><strong>PO-2510-032</strong></td>
                                                <td>SMAN 3 Surabaya</td>
                                                <td>Jl. Mayjen Sungkono No. 99, Surabaya</td>
                                                <td class="text-right">620</td>
                                                <td>Diterima</td>
                                                
                                            </tr>

                                            <tr class="table-warning">
                                                <td><strong>PO-2510-029</strong></td>
                                                <td>SDN 12 Surabaya</td>
                                                <td>Jl. Ngagel Jaya Selatan No. 45, Surabaya</td>
                                                <td class="text-right">1.050</td>
                                                <td>Proses Kirim</td>
                                                
                                            </tr>

                                            <tr class="">
                                                <td><strong>PO-2510-021</strong></td>
                                                <td>SMPN 2 Surabaya</td>
                                                <td>Jl. Margorejo Indah No. 20, Surabaya</td>
                                                <td class="text-right">980</td>
                                                <td>Diterima</td>
                                                
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Stok Ready -->
                    <div class="col-lg-12">
                        <div class="card card-custom">
                            <div class="card-header card-header-custom-purple">
                                <h3 class="card-title">
                                    <i class="fas fa-warehouse mr-1"></i>
                                    Stok Barang Ready
                                </h3>

                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>Kode</th>
                                                <th>Nama Barang</th>
                                                <th class="text-right">Ready</th>
                                                <th class="text-right">Sisa PO</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><strong>BRG-0001</strong></td>
                                                <td>Sepatu</td>
                                                <td class="text-right">4.320</td>
                                                <td class="text-right">500</td>
                                            </tr>
                                            <tr>
                                                <td><strong>BRG-0007</strong></td>
                                                <td>Celana Putih</td>
                                                <td class="text-right">1.180</td>
                                                <td class="text-right">200</td>
                                            </tr>
                                            <tr>
                                                <td><strong>BRG-0123</strong></td>
                                                <td>Baju Putih</td>
                                                <td class="text-right">620</td>
                                                <td class="text-right">150</td>
                                            </tr>
                                            <tr>
                                                <td><strong>BRG-0450</strong></td>
                                                <td>Topi</td>
                                                <td class="text-right">240</td>
                                                <td class="text-right">0</td>
                                            </tr>
                                            <tr>
                                                <td><strong>BRG-0788</strong></td>
                                                <td>Jilbab</td>
                                                <td class="text-right">9.800</td>
                                                <td class="text-right">1.200</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="row">
                                    <div class="col-sm-6 col-12">
                                        <div class="description-block">
                                            <h5 class="description-header">18</h5>
                                            <span class="description-text">Jumlah Barang</span>
                                        </div>
                                    </div>

                                    <div class="col-sm-6 col-12">
                                        <div class="description-block">
                                            <h5 class="description-header text-success">1.240 </h5>
                                            <span class="description-text">Jumlah Stok Ready</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Order Customer / Fulfillment -->


            </div>
        </section>
    </div>
@endsection
