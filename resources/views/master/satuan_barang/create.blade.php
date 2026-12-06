@extends('layouts.app')
@section('title', 'Tambah Satuan Barang')
@section('content')
<div class="content-wrapper">
    <div class="content-header"><div class="container-fluid"><h1>Tambah Satuan Barang</h1></div></div>
    <section class="content"><div class="container-fluid">
        <div class="card card-primary card-outline">
            <form method="POST" action="{{ route('satuan_barangs.store') }}">
                @include('master.satuan_barang._form')
            </form>
        </div>
    </div></section>
</div>
@endsection
