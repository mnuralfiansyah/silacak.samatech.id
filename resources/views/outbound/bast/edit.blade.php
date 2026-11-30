@extends('layouts.app')

@section('title', 'Edit Serah Terima BAST')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-edit text-warning"></i> Edit Serah Terima BAST</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('basts.index') }}">Serah Terima BAST</a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-warning card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-edit"></i> Form Edit Serah Terima BAST</h3>
                </div>
                @include('outbound.bast._form', ['action' => route('basts.update', $bast->id), 'method' => 'PUT'])
            </div>
        </div>
    </section>
</div>
@endsection
