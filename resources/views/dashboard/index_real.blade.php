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
                                <span class="info-box-number h2 mb-0">{{ number_format($customerCount ?? 0, 0, ',', '.') }}</span>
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
                                <span class="info-box-number h2 mb-0">{{ number_format($shippingCount ?? 0, 0, ',', '.') }}</span>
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
                                <span class="info-box-number h2 mb-0">{{ number_format($arrivedCount ?? 0, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>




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
                                            @forelse($sjRows as $row)
                                                <tr class="{{ $row['rowClass'] }}">
                                                    <td><strong>{{ $row['nomor'] }}</strong></td>
                                                    <td>{{ $row['nama'] }}</td>
                                                    <td>{{ $row['alamat'] }}</td>
                                                    <td class="text-right">{{ number_format($row['qty'] ?? 0, 0, ',', '.') }}</td>
                                                    <td>{{ $row['status'] }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted">Tidak ada data pengiriman</td>
                                                </tr>
                                            @endforelse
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
                                            @forelse ($barangs as $barang)
                                                <tr>
                                                    <td>{{ $barang->kode_barang }}</td>
                                                    <td>{{ $barang->nama_barang }}</td>
                                                    <td class="text-right"> {{ number_format($barang->stok_ready, 0, ',', '.') }}</td>
                                                    <td class="text-right"> {{ number_format($barang->sisa_po, 0, ',', '.') }}</td>
                                                </tr>
                                            @empty

                                            <tr>
                                                <td colspan="4" class="text-center">  Tidak Ada Barang</td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="row">
                                    <div class="col-sm-4 col-12">
                                        <div class="description-block">
                                            <h5 class="description-header"> {{ number_format($barangs->count(), 0, ',', '.') }}</h5>
                                            <span class="description-text">Jumlah Barang</span>
                                        </div>
                                    </div>

                                    <div class="col-sm-4 col-12">
                                        <div class="description-block">
                                            <h5 class="description-header text-success"> {{ number_format($barangs->sum('stok_ready'), 0, ',', '.') }} </h5>
                                            <span class="description-text">Jumlah Stok Ready</span>
                                        </div>
                                    </div>

                                    <div class="col-sm-4 col-12">
                                        <div class="description-block">
                                            <h5 class="description-header text-danger"> {{ number_format($barangs->sum('sisa_po'), 0, ',', '.') }}</h5>
                                            <span class="description-text">Jumlah Sisa PO</span>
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
