<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Models\Setting::appName() }} | Sign In</title>

    @include('layouts.css')

    <style>
        body.login-page {
            background: radial-gradient(1200px 600px at 10% 10%, #e8f0ff 0, #edf2f7 45%, #f7fafc 100%);
            min-height: 100vh;
        }
        .brand-title {
            font-weight: 800;
            letter-spacing: .2px;
        }
        .brand-title b { color:#1d4ed8; } /* Distro highlight */
        .login-box {
            width: 420px;
            max-width: 92%;
        }
        .card-auth {
            border: 1px solid #e5e7eb;
            border-top: 3px solid #1d4ed8;
            border-radius: 14px;
            box-shadow: 0 12px 24px rgba(0,0,0,.06);
        }
        .card-auth .card-header {
            border-bottom: 1px solid #edf2f7 !important;
            background: #fff;
            border-top-left-radius: 14px;
            border-top-right-radius: 14px;
            padding: 22px 20px;
        }
        .card-auth .card-body {
            padding: 22px 20px 16px 20px;
        }
        .tagline {
            color:#4b5563;
            margin-bottom: 18px;
            line-height: 1.45;
        }
        .form-control {
            height: 44px;
            border-radius: 10px;
        }
        .input-group-text {
            background: #f8fafc;
            border-left: 0;
            border-radius: 0 10px 10px 0;
        }
        .form-control:focus {
            border-color:#1d4ed8;
            box-shadow: 0 0 0 .2rem rgba(29,78,216,.12);
        }
        .btn-primary {
            background:#1d4ed8;
            border-color:#1d4ed8;
            border-radius: 10px;
            height: 44px;
            font-weight: 600;
        }
        .btn-primary:hover { filter: brightness(1.05); }
        .links a { color:#1d4ed8; }
        .remember .icheck-primary > input:first-child + label::before {
            border-radius: 6px;
        }
        .footer-note {
            color:#6b7280;
            font-size: .85rem;
            text-align: center;
            padding: 8px 0 14px;
        }
    </style>
</head>
<body class="hold-transition login-page">
<div class="login-box">
    <div class="card card-outline card-auth">
        <div class="card-header text-center">
            <a href="{{ url('/') }}" class="h5 brand-title">
                <b>{{ \App\Models\Setting::appName() }}</b>
            </a>
        </div>

        <div class="card-body">
            @if (\App\Models\Setting::appTagline() !== '')
                <p class="tagline">
                    {{ \App\Models\Setting::appTagline() }}
                </p>
            @endif

            <form action="{{ route('login') }}" method="post" novalidate>
                @csrf

                {{-- Email --}}
                <div class="input-group mb-3">
                    <input
                        type="email"
                        name="email"
                        class="form-control @error('email') is-invalid @enderror"
                        placeholder="Email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="username"
                        autofocus
                    >
                    <div class="input-group-append">
                        <div class="input-group-text"><span class="fas fa-envelope"></span></div>
                    </div>
                    @error('email')
                        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>

                {{-- Password --}}
                <div class="input-group mb-2">
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Password"
                        required
                        autocomplete="current-password"
                    >
                    <div class="input-group-append">
                        <button class="input-group-text" type="button" id="togglePassword" title="Show/Hide password" style="cursor:pointer;">
                            <span class="fas fa-eye" id="eyeIcon"></span>
                        </button>
                    </div>
                    @error('password')
                        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3 remember">
                    <div class="icheck-primary">
                        <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                        <label for="remember">Remember Me</label>
                    </div>
                    <button type="submit" class="btn btn-primary px-4">Sign In</button>
                </div>
            </form>

            <div class="links">
                <p class="mb-1"><a href="{{ route('password.request') }}">I forgot my password</a></p>
            </div>
        </div>

        <div class="footer-note">
            &copy; {{ date('Y') }} {{ \App\Models\Setting::appName() }}
        </div>
    </div>
</div>

@include('layouts.js')
<script>
    // Toggle show/hide password
    (function () {
        const pwd = document.getElementById('password');
        const btn = document.getElementById('togglePassword');
        const icon = document.getElementById('eyeIcon');
        if (pwd && btn && icon) {
            btn.addEventListener('click', function () {
                const isPwd = pwd.getAttribute('type') === 'password';
                pwd.setAttribute('type', isPwd ? 'text' : 'password');
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            });
        }
    })();
</script>
</body>
</html>
