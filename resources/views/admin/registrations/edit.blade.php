@extends('layouts.admin')

@section('title', 'Edit Tiket #' . $registration['id'] . ' · Admin Portal')

@section('content')
    <main class="registration-page admin-form-page">
        <div class="registration-intro">
            <a class="back-link" href="{{ route('admin.registrations.index') }}">← Kembali ke Dashboard Admin</a>
            <p class="eyebrow">Admin Update · Supabase CRUD</p>
            <h1>Edit data <em>tiket.</em></h1>
            <p>Memperbarui data registrasi <strong>#{{ $registration['id'] }}</strong> secara langsung di database Supabase.</p>
            <div class="mini-event-card">
                <span class="mini-event-icon">✧</span>
                <div><strong>{{ $registration['full_name'] }}</strong><span>{{ $registration['email'] }}</span></div>
                <span class="demo-chip">EDIT #{{ $registration['id'] }}</span>
            </div>
        </div>

        <section class="form-card" aria-labelledby="edit-heading">
            <div class="form-heading">
                <p class="eyebrow">Perbarui rincian tiket</p>
                <h2 id="edit-heading">Edit registrasi #{{ $registration['id'] }}</h2>
                <p>Kolom bertanda <span class="required-mark">*</span> wajib diisi.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger form-alert" role="alert">
                    <strong>Periksa kembali:</strong> {{ $errors->first('supabase') ?: 'Mohon lengkapi kolom yang ditandai.' }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.registrations.update', $registration['id']) }}" novalidate>
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label" for="full_name">Nama lengkap <span class="required-mark">*</span></label>
                    <input class="form-control @error('full_name') is-invalid @enderror" id="full_name" name="full_name"
                           type="text" value="{{ old('full_name', $registration['full_name']) }}" maxlength="120" required>
                    @error('full_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="email">Alamat email <span class="required-mark">*</span></label>
                    <input class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                           type="email" value="{{ old('email', $registration['email']) }}" maxlength="255" required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="phone">Nomor telepon <span class="required-mark">*</span></label>
                    <input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone"
                           type="tel" value="{{ old('phone', $registration['phone']) }}" maxlength="25" required>
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3">
                    <div class="col-sm-7 mb-3">
                        <label class="form-label" for="ticket_category">Kategori tiket <span class="required-mark">*</span></label>
                        <select class="form-select @error('ticket_category') is-invalid @enderror" id="ticket_category"
                                name="ticket_category" required>
                            @foreach ($ticketCategories as $key => $category)
                                <option value="{{ $key }}" data-price="{{ $category['price'] }}"
                                    @selected(old('ticket_category', $registration['ticket_category']) === $key)>
                                    {{ $category['label'] }} — Rp {{ number_format($category['price'], 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                        @error('ticket_category')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-sm-5 mb-3">
                        <label class="form-label" for="ticket_quantity">Jumlah tiket <span class="required-mark">*</span></label>
                        <input class="form-control @error('ticket_quantity') is-invalid @enderror" id="ticket_quantity"
                               name="ticket_quantity" type="number" min="1" max="4"
                               value="{{ old('ticket_quantity', $registration['ticket_quantity']) }}" required>
                        @error('ticket_quantity')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="price-preview" aria-live="polite">
                    <span>Total harga terbaru</span>
                    <strong id="price_total">Rp {{ number_format((int) $registration['unit_price'] * (int) $registration['ticket_quantity'], 0, ',', '.') }}</strong>
                </div>

                <div class="edit-actions">
                    <a class="btn-outline-rose" href="{{ route('admin.registrations.index') }}">Batal</a>
                    <button class="btn btn-rose" type="submit">Simpan Perubahan <span aria-hidden="true">↗</span></button>
                </div>
            </form>
        </section>
    </main>
@endsection
