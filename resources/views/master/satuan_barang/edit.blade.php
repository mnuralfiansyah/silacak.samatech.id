@extends('layouts.app')
@section('title', 'Edit Satuan Barang')
@section('content')
<div class="content-wrapper">
    <div class="content-header"><div class="container-fluid"><h1>Edit Satuan Barang</h1></div></div>
    <section class="content"><div class="container-fluid">
        <div class="card card-primary card-outline">
            <form method="POST" action="{{ route('satuan_barangs.update', $satuan_barang) }}">
                @method('PUT')
                @include('master.satuan_barang._form')
            </form>
        </div>
    </div></section>
</div>
@endsection
