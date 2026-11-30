@extends('layouts.app')

@section('title','Profil Admin')

@section('content')
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-user-cog text-primary"></i> Profil</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
            <li class="breadcrumb-item active">Profil</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-md-6">
          <div class="card card-primary card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-id-card"></i> Informasi Pengguna</h3>
            </div>
            <div class="card-body">
              <div class="form-group">
                <label>Nama</label>
                <input type="text" class="form-control" value="{{ $user->name ?? '-' }}" disabled>
              </div>
            </div>
          </div>
        </div>

        <div class="col-md-6">
          <div class="card card-secondary card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-key"></i> Ganti Password</h3>
            </div>
            <form method="POST" action="{{ route('profile.update') }}">
              @csrf
              @method('PATCH')
              <div class="card-body">
                <div class="form-group">
                  <label for="old_password">Password Lama</label>
                  <input type="password" id="old_password" name="old_password" class="form-control @error('old_password') is-invalid @enderror" required autocomplete="current-password">
                  @error('old_password')
                    <span class="invalid-feedback">{{ $message }}</span>
                  @enderror
                </div>
                <div class="form-group">
                  <label for="password">Password Baru</label>
                  <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="6" required autocomplete="new-password">
                  @error('password')
                    <span class="invalid-feedback">{{ $message }}</span>
                  @enderror
                </div>
                <div class="form-group">
                  <label for="password_confirmation">Konfirmasi Password Baru</label>
                  <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" minlength="6" required autocomplete="new-password">
                </div>
              </div>
              <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@if (session('success'))
<script>
  Swal.fire({ icon: 'success', title: 'Berhasil', text: @json(session('success')), timer: 2400, showConfirmButton: false });
  </script>
@endif
@if (session('error'))
<script>
  Swal.fire({ icon: 'error', title: 'Gagal', text: @json(session('error')), showConfirmButton: true });
</script>
@endif
@endpush

