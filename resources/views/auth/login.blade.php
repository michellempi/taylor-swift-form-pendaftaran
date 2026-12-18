@extends('layouts.admin')

@section('title', 'Admin Login · Supabase Auth · Concert Night')

@section('content')
    <main class="auth-page">
        <section class="form-card auth-card" aria-labelledby="login-heading">
            <div class="form-heading text-center">
                <p class="eyebrow"><span class="eyebrow-star">✳</span> Admin Portal · Supabase Auth</p>
                <h1 id="login-heading">Admin <em>Sign In.</em></h1>
                <p>Khusus panitia/admin untuk memantau Realtime Database dan mengelola CRUD data tiket konser.</p>
            </div>

            @if (! $supabaseConfigured)
                <div class="alert alert-warning form-alert" role="alert">
                    <strong>Supabase belum dikonfigurasi.</strong> Isi <code>SUPABASE_URL</code> dan <code>SUPABASE_KEY</code> di file <code>.env</code> terlebih dahulu.
                </div>
            @endif

            @if (session('auth_notice'))
                <div class="alert alert-info form-alert" role="alert">
                    {{ session('auth_notice') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger form-alert" role="alert">
                    <strong>Login gagal:</strong> {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('auth.login.submit') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">Admin email <span class="required-mark">*</span></label>
                    <input class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                           type="email" value="{{ old('email') }}" autocomplete="email" placeholder="admin@example.com" required>
                </div>

                <div class="mb-4">
                    <label class="form-label" for="password">Password <span class="required-mark">*</span></label>
                    <input class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                           type="password" autocomplete="current-password" required>
                </div>

                <button class="btn btn-rose submit-button" type="submit">
                    Masuk ke Dashboard Admin <span aria-hidden="true">↗</span>
                </button>
            </form>

            <p class="auth-switch">
                Belum punya akun admin? <a href="{{ route('auth.register') }}">Daftar akun Admin (Sign Up)</a>
            </p>
        </section>
    </main>
@endsection
