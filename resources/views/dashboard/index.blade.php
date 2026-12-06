@extends('layouts.app')

@section('report_lightweight_assets', '1')
@section('title', 'Dashboard')

@push('css')
<style>
    @include('reporting.customer_order_report.partials.status_card_styles')
    @include('dashboard.partials.progres_sorting_styles')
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
            @if ($ringkasanProyek)
                <div class="alert alert-light border py-2">
                    <i class="fas fa-layer-group text-success mr-1"></i>
                    <b>Semua Proyek</b>: kartu di bawah adalah total {{ $ringkasanProyek->count() }} proyek.
                    Pilih proyek di navbar atau tombol <b>Masuk sebagai</b> untuk membuka Activity dan Master Data.
                </div>
            @endif
            @include('reporting.customer_order_report.partials.status_cards')
            @include('dashboard.partials.progres_sorting')
            @if ($ringkasanProyek)
                @include('dashboard._ringkasan_proyek')
            @endif
        </div>
    </section>
</div>
@endsection
