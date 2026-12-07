@extends('layouts.app')

@section('title', 'Tambah User')

@section('content')
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-plus-circle text-primary"></i> Tambah User
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('users.index') }}">User</a></li>
                        <li class="breadcrumb-item active">Tambah</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">

                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-edit"></i> Form Tambah User Baru
                            </h3>
                        </div>

                        <form action="{{ route('users.store') }}" method="POST" id="formUser" autocomplete="off">
                            @csrf

                            <div class="card-body">
                                @if (\App\Support\ProyekAktif::modeSemuaProyek() && \App\Support\ProyekAktif::perluSaring())
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        Anda di mode <strong>Semua Proyek</strong>: di sini hanya bisa membuat akun <strong>superadmin</strong>.
                                        Akun lain wajib milik satu proyek (tanpa proyek tidak bisa login), jadi pilih proyeknya dulu di navbar.
                                    </div>
                                @endif
                                {{-- Penyedia --}}
                                @if(!empty($authIsSuperadmin))
                                    <div class="form-group">
                                        <label for="penyedia_id" class="form-label">Penyedia</label>
                                        <select id="penyedia_id" name="penyedia_id" class="form-control select2 @error('penyedia_id') is-invalid @enderror">
                                            <option value="">-- Semua (Super Admin) --</option>
                                            @foreach($penyedias as $p)
                                                <option value="{{ $p->id }}" {{ (string)old('penyedia_id') === (string)$p->id ? 'selected' : '' }}>{{ $p->nama_penyedia }}</option>
                                            @endforeach
                                        </select>
                                        @error('penyedia_id')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                @else
                                    <input type="hidden" name="penyedia_id" value="{{ auth()->user()->penyedia_id }}">
                                @endif
                                {{-- Nama Lengkap --}}
                                <div class="form-group">
                                    <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" id="name" name="name"
                                           class="form-control @error('name') is-invalid @enderror"
                                           placeholder="Masukkan nama lengkap"
                                           value="{{ old('name') }}" required>
                                    @error('name')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>

                                {{-- Username --}}
                                <div class="form-group">
                                    <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                    <input type="text" id="username" name="username"
                                           class="form-control @error('username') is-invalid @enderror"
                                           placeholder="Masukkan username unik (tanpa spasi)"
                                           value="{{ old('username') }}" required>
                                    @error('username')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                    <small class="form-text text-muted">
                                        Gunakan kombinasi huruf/angka tanpa spasi. Contoh: <code>alfin01</code>.
                                    </small>
                                </div>

                                {{-- Email --}}
                                <div class="form-group">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="far fa-envelope"></i></span>
                                        </div>
                                        <input type="email" id="email" name="email"
                                               class="form-control @error('email') is-invalid @enderror"
                                               placeholder="nama@domain.com"
                                               value="{{ old('email') }}" required>
                                    </div>
                                    @error('email')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>

                                {{-- Password --}}
                                <div class="form-group">
                                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" id="password" name="password"
                                               class="form-control @error('password') is-invalid @enderror"
                                               placeholder="Minimal 8 karakter" required>
                                        <div class="input-group-append">
                                            <button class="btn btn-outline-secondary" type="button" id="btnTogglePwd">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-outline-secondary" type="button" id="btnGenPwd">
                                                <i class="fas fa-magic"></i>
                                            </button>
                                        </div>
                                    </div>
                                    @error('password')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>

                                {{-- Role (Select2) --}}
                                <div class="form-group">
                                    <label for="role_id" class="form-label">Role <span class="text-danger">*</span></label>
                                    <select id="role_id" name="role_id"
                                            class="form-control select2 @error('role_id') is-invalid @enderror"
                                            data-placeholder="-- Pilih Role --" required>
                                        <option value=""></option>
                                        @foreach($roles as $r)
                                            <option value="{{ $r->id }}" {{ old('role_id') == $r->id ? 'selected' : '' }}>
                                                {{ $r->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('role_id')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="form-group" id="customerField" style="display:none;">
                                    <label for="customer_id" class="form-label">Sekolah <span class="text-danger">*</span></label>
                                    <select id="customer_id" name="customer_id"
                                            class="form-control select2 @error('customer_id') is-invalid @enderror"
                                            data-placeholder="-- Pilih Sekolah --">
                                        <option value=""></option>
                                        @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                                {{ $customer->nama_customer }}{{ $customer->jenis_sekolah ? ' ('.$customer->jenis_sekolah.')' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('customer_id')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="card-footer bg-light">
                                <div class="row">
                                    <div class="col-lg-6 col-12 mb-2 mb-lg-0">
                                        <button type="submit" class="btn btn-success btn-lg btn-block shadow-sm">
                                            <i class="fas fa-save"></i> Simpan Data User
                                        </button>
                                    </div>
                                    <div class="col-lg-3 col-6">
                                        <button type="reset" class="btn btn-warning btn-lg btn-block shadow-sm">
                                            <i class="fas fa-redo"></i> Reset
                                        </button>
                                    </div>
                                    <div class="col-lg-3 col-6">
                                        <a href="{{ route('users.index') }}" class="btn btn-secondary btn-lg btn-block shadow-sm">
                                            <i class="fas fa-times"></i> Batal
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('css')
    <!-- Select2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css">

    <style>
        .card-primary.card-outline { border-top: 3px solid #007bff; box-shadow: 0 0 20px rgba(0,0,0,.06); }
        .card-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; }
        .card-header .card-title { font-weight: 600; font-size: 1.15rem; }
        .form-label { font-weight: 600; margin-bottom: .5rem; display: block; }
        .form-control { min-height: 48px; font-size: 1rem; }
        .select2-container--bootstrap4 .select2-selection--single { min-height: 48px; }
        .select2-container--bootstrap4 .select2-selection__rendered { line-height: 46px; }
        .select2-container--bootstrap4 .select2-selection__arrow { height: 46px; }
        .btn-lg { font-weight: 600; letter-spacing: .2px; }
    </style>
@endpush

@push('js')
<!-- Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<!-- jQuery Validation -->
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(function () {
    // Inisialisasi Select2
    $('.select2').select2({
        theme: 'bootstrap4',
        width: '100%',
        placeholder: '-- Pilih Role --',
        allowClear: true
    });

    function toggleCustomerField() {
        const selectedText = ($('#role_id option:selected').text() || '').trim().toLowerCase();
        const isSekolah = selectedText === 'sekolah';
        $('#customerField').toggle(isSekolah);
        $('#customer_id').prop('required', isSekolah);
        if (!isSekolah) {
            $('#customer_id').val(null).trigger('change');
        }
    }

    $('#role_id').on('change', toggleCustomerField);
    toggleCustomerField();

    // Toggle show/hide password
    $('#btnTogglePwd').on('click', function(){
        const $pwd = $('#password');
        const type = $pwd.attr('type') === 'password' ? 'text' : 'password';
        $pwd.attr('type', type);
        $(this).find('i').toggleClass('fa-eye fa-eye-slash');
    });

    // Generate random password
    $('#btnGenPwd').on('click', function(){
        const pass = genPassword(12);
        $('#password').val(pass);
        const $btn = $(this);
        $btn.html('<i class="fas fa-check text-success"></i>');
        setTimeout(()=> $btn.html('<i class="fas fa-magic"></i>'), 900);
    });

    function genPassword(len) {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*()';
        let out = '';
        for (let i=0; i<len; i++) out += chars.charAt(Math.floor(Math.random() * chars.length));
        return out;
    }

    // jQuery Validate
    $('#formUser').validate({
        rules: {
            name: { required: true, minlength: 3, maxlength: 255 },
            username: { required: true, minlength: 3, maxlength: 50 },
            email: { required: true, email: true, maxlength: 255 },
            password: { required: true, minlength: 8 },
            role_id: { required: true },
            customer_id: {
                required: function() {
                    return (($('#role_id option:selected').text() || '').trim().toLowerCase() === 'sekolah');
                }
            }
        },
        messages: {
            name: { required: "Nama wajib diisi" },
            username: { required: "Username wajib diisi", minlength: "Minimal 3 karakter", maxlength: "Maksimal 50 karakter" },
            email: { required: "Email wajib diisi", email: "Format email tidak valid" },
            password: { required: "Password wajib diisi", minlength: "Minimal 8 karakter" },
            role_id: { required: "Role wajib dipilih" },
            customer_id: { required: "Sekolah wajib dipilih untuk role sekolah" }
        },
        errorElement: 'span',
        errorPlacement: function(error, element){
            error.addClass('invalid-feedback');
            if (element.hasClass('select2-hidden-accessible')) {
                error.insertAfter(element.next('.select2'));
            } else {
                error.insertAfter(element);
            }
        },
        highlight: el => $(el).addClass('is-invalid'),
        unhighlight: el => $(el).removeClass('is-invalid')
    });
});
</script>

@if (session('success'))
<script>
Swal.fire({ icon:'success', title:'Berhasil', text:@json(session('success')), timer:3000, showConfirmButton:false });
</script>
@endif

@if (session('error'))
<script>
Swal.fire({ icon:'error', title:'Gagal', text:@json(session('error')), showConfirmButton:true });
</script>
@endif
@endpush
