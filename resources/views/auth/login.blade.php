@extends('layouts.auth')

@section('title', 'Masuk - Portal Pelaporan SIMRS')

@section('content')
<style>
    .auth-left {
        background-color: #f8fafc;
        background-image:
            linear-gradient(120deg, rgba(0, 119, 116, 0.10), rgba(0, 119, 116, 0.04)),
            url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23007774' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }

    .auth-right {
        background-color: #007774;
        background-image: linear-gradient(160deg, #007774 0%, #005f5c 100%);
    }

    .input-group {
        margin-bottom: 1rem;
        min-width: 0;
    }

    .input-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        font-size: 0.9rem;
        color: #0f172a;
    }

    .input-group input {
        width: 100%;
        padding: 0.8rem 2.75rem 0.8rem 0.95rem;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        font-size: 1rem;
        min-width: 0;
        max-width: 100%;
        transition: all 0.2s;
        background: #ffffff;
        color: #0f172a;
    }

    .input-group input::placeholder {
        color: #94a3b8;
    }

    .input-group input:focus {
        outline: none;
        border-color: #007774;
        box-shadow: 0 0 0 4px rgba(0, 119, 116, 0.12);
    }

    .input-group input.border-red-400 {
        border-color: #f87171;
    }

    .input-icon-wrapper {
        position: relative;
    }

    .input-icon {
        position: absolute;
        right: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 1.25rem;
        z-index: 1;
    }

    .toggle-password {
        cursor: pointer;
    }

    .login-btn {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 0.9rem 1rem;
        border: none;
        border-radius: 10px;
        background: #007774;
        color: #ffffff;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 10px 20px rgba(0, 119, 116, 0.22);
        transition: all 0.2s;
    }

    .login-btn:hover {
        background: #005f5c;
        transform: translateY(-1px);
    }

    .login-btn:active {
        transform: translateY(0);
    }

    .error-message {
        background: #fef2f2;
        border: 1px solid #fee2e2;
        color: #dc2626;
        padding: 0.75rem 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.875rem;
    }

    .success-message {
        background: #f0fdfa;
        border: 1px solid #ccfbf1;
        color: #007774;
        padding: 0.75rem 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.875rem;
    }
</style>

<div class="login-container flex w-full flex-col overflow-x-hidden lg:flex-row min-h-screen">
    <!-- Left Side - Branding Panel -->
    <div class="auth-right relative flex w-full min-w-0 flex-col justify-center items-center min-h-[32vh] lg:min-h-screen lg:w-3/5 px-5 sm:px-6 py-8 lg:py-12 lg:order-1 overflow-hidden">
        <!-- Decorative circles -->
        <div class="pointer-events-none absolute -top-24 -left-24 h-64 w-64 rounded-full border border-white/10" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-32 -right-20 h-80 w-80 rounded-full border border-white/10" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-col items-center text-center">
            <img src="{{ asset('images/logo-azra-mutu.png') }}" alt="Logo RS Azra"
                class="w-48 sm:w-56 lg:w-72 h-auto mx-auto mb-4 lg:mb-6">

            <h1 class="w-full max-w-full text-xl sm:text-3xl lg:text-5xl font-semibold text-white leading-snug tracking-[0.16em] sm:tracking-widest break-words">
                PORTAL PELAPORAN SIMRS
            </h1>
            <p class="text-white/85 text-sm lg:text-base text-center mt-2 lg:mt-3 max-w-xl">
                Pelaporan Keluhan &amp; Kendala Layanan SIMRS Rumah Sakit Azra
            </p>
        </div>
    </div>

    <!-- Right Side - Login Form -->
    <div class="auth-left flex w-full min-w-0 justify-center items-center min-h-[68vh] lg:min-h-screen lg:w-2/5 px-5 sm:px-8 py-8 lg:py-12 lg:order-2">
        <form method="POST" action="{{ route('login') }}" class="w-full min-w-0 max-w-[430px]" autocomplete="on">
            @csrf

            @if (session('error'))
                <div class="error-message">
                    <i class="ri-error-warning-line"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if (session('success'))
                <div class="success-message">
                    <i class="ri-checkbox-circle-line"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <h2 class="text-2xl font-semibold text-slate-800 mb-1">Masuk</h2>
            <p class="text-slate-500 text-sm mb-6">Gunakan akun SIMRS Anda untuk melanjutkan</p>

            <div class="input-group">
                <label for="login">Nama Pengguna</label>
                <div class="input-icon-wrapper">
                    <input type="text" name="login" id="login" value="{{ old('login', old('email')) }}" required
                        autofocus autocomplete="username" autocapitalize="none" spellcheck="false"
                        placeholder="Masukkan nama pengguna"
                        class="@error('login') border-red-400 @enderror @error('email') border-red-400 @enderror">
                    <i class="ri-user-line input-icon"></i>
                </div>
                @error('login')
                    <p class="mt-1 text-red-500 text-sm">{{ $message }}</p>
                @enderror
            </div>

            <div class="input-group">
                <label for="password">Kata Sandi</label>
                <div class="input-icon-wrapper">
                    <input type="password" name="password" id="password" required autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                        class="@error('password') border-red-400 @enderror">
                    <i class="ri-lock-line input-icon toggle-password" role="button" tabindex="0"
                        aria-label="Tampilkan kata sandi"></i>
                </div>
                @error('password')
                    <p class="mt-1 text-red-500 text-sm">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between mb-5">
                <label class="flex items-center text-sm text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" id="remember"
                        class="w-4 h-4 text-teal-600 border-gray-300 rounded focus:ring-teal-500">
                    <span class="ml-2">Ingat saya</span>
                </label>
            </div>

            <button type="submit" class="login-btn">
                <i class="ri-login-circle-line"></i>
                Masuk
            </button>

            <p class="mt-6 text-center text-xs text-slate-500">
                &copy; {{ date('Y') }} Rumah Sakit Azra &middot; Instalasi SIMRS
            </p>
        </form>
    </div>
</div>

<script>
    (function () {
        const toggle = document.querySelector('.toggle-password');
        if (!toggle) return;

        const input = toggle.parentElement.querySelector('input');

        function togglePassword() {
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            toggle.classList.toggle('ri-lock-line', !isHidden);
            toggle.classList.toggle('ri-lock-unlock-line', isHidden);
            toggle.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        }

        toggle.addEventListener('click', togglePassword);
        toggle.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                togglePassword();
            }
        });
    })();
</script>
@endsection
