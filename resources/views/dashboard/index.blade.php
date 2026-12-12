@extends('layouts.app')

@section('report_lightweight_assets', '1')
@section('title', 'Dashboard')

@push('css')
<style>
    @if ($kartuProyek)
        @include('dashboard.partials.kartu_proyek_styles')
    @else
        @include('reporting.customer_order_report.partials.status_card_styles')
        @if (\App\Support\ProyekAktif::rakitan())
            @include('reporting.customer_order_report.partials.status_card_rakitan_styles')
        @endif
        @include('dashboard.partials.progres_sorting_styles')
    @endif
</style>
@endpush

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <h1 class="m-0">Dashboard</h1>
        </div>
    </div>
    <section class="content">
        <div class="container-fluid">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-warning">{{ session('error') }}</div>
            @endif
            {{-- Superadmin di mode Semua Proyek hanya melihat kartu per proyek; kartu status dan
                 Progres Sorting tampil setelah masuk ke satu proyek. --}}
            @if ($kartuProyek)
                @include('dashboard._kartu_proyek')
            @else
                @include('reporting.customer_order_report.partials.status_cards')
                {{-- Proyek rakitan (kubar) memakai Progres Pengiriman, proyek standar Progres Sorting. --}}
                @isset($progresPengiriman)
                    @include('dashboard.partials.progres_pengiriman')
                @else
                    @include('dashboard.partials.progres_sorting')
                @endisset
            @endif
        </div>
    </section>
</div>
@endsection
