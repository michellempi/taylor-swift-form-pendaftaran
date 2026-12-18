@extends('layouts.app')

@section('title', 'Sign Up · Supabase Auth · Concert Night')

@section('content')
    <main class="auth-page">
        <section class="form-card auth-card" aria-labelledby="signup-heading">
            <div class="form-heading text-center">
                <p class="eyebrow"><span class="eyebrow-star">✳</span> Supabase Authentication</p>
                <h1 id="signup-heading">Create your <em>account.</em></h1>
                <p>Register an admin/staff account via Supabase Auth to manage concert ticket registrations.</p>
            </div>

            @if (! $supabaseConfigured)
                <div class="alert alert-warning form-alert" role="alert">
                    <strong>Supabase belum dikonfigurasi.</strong> Isi <code>SUPABASE_URL</code> dan <code>SUPABASE_KEY</code> di file <code>.env</code> terlebih dahulu.
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger form-alert" role="alert">
                    <strong>Sign up gagal:</strong> {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('auth.register.submit') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="full_name">Full name <span class="required-mark">*</span></label>
                    <input class="form-control @error('full_name') is-invalid @enderror" id="full_name" name="full_name"
                           type="text" value="{{ old('full_name') }}" autocomplete="name" maxlength="120" required>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="email">Email address <span class="required-mark">*</span></label>
                    <input class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                           type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">Password <span class="required-mark">*</span></label>
                    <input class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                           type="password" autocomplete="new-password" minlength="6" required>
                    <div class="form-text">Minimal 6 karakter.</div>
                </div>

                <div class="mb-4">
                    <label class="form-label" for="password_confirmation">Confirm password <span class="required-mark">*</span></label>
                    <input class="form-control" id="password_confirmation" name="password_confirmation"
                           type="password" autocomplete="new-password" minlength="6" required>
                </div>

                <button class="btn btn-rose submit-button" type="submit">
                    Create Supabase account <span aria-hidden="true">↗</span>
                </button>
            </form>

            <p class="auth-switch">
                Sudah punya akun? <a href="{{ route('auth.login') }}">Login di sini</a>
            </p>
        </section>
    </main>
@endsection
