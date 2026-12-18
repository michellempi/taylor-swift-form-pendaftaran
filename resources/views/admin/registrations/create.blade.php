@extends('layouts.admin')

@section('title', 'Tambah Pendaftar Manual · Admin Portal')

@section('content')
    <main class="registration-page admin-form-page">
        <div class="registration-intro">
            <a class="back-link" href="{{ route('admin.registrations.index') }}">← Kembali ke Dashboard Admin</a>
            <p class="eyebrow">Admin Create · Supabase CRUD</p>
            <h1>Tambah data <em>pendaftar.</em></h1>
            <p>Gunakan form ini untuk menginput pendaftar tiket secara manual langsung dari halaman Admin ke database Supabase.</p>
            <div class="mini-event-card">
                <span class="mini-event-icon">✳</span>
                <div><strong>Input Admin Backoffice</strong><span>Tersimpan langsung ke tabel Supabase</span></div>
                <span class="demo-chip">CREATE</span>
            </div>
        </div>

        <section class="form-card" aria-labelledby="admin-create-heading">
            <div class="form-heading">
                <p class="eyebrow">Data pendaftar baru</p>
                <h2 id="admin-create-heading">Form input tiket (Admin)</h2>
                <p>Kolom bertanda <span class="required-mark">*</span> wajib diisi.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger form-alert" role="alert">
                    <strong>Periksa kembali:</strong> {{ $errors->first('supabase') ?: 'Mohon lengkapi kolom yang ditandai.' }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.registrations.store') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="full_name">Nama lengkap <span class="required-mark">*</span></label>
                    <input class="form-control @error('full_name') is-invalid @enderror" id="full_name" name="full_name"
                           type="text" value="{{ old('full_name') }}" maxlength="120" required>
                    @error('full_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="email">Alamat email <span class="required-mark">*</span></label>
                    <input class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                           type="email" value="{{ old('email') }}" maxlength="255" required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="phone">Nomor telepon <span class="required-mark">*</span></label>
                    <input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone"
                           type="tel" value="{{ old('phone') }}" placeholder="+62 812 3456 7890" maxlength="25" required>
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
                                    @selected(old('ticket_category', 'lavender-haze') === $key)>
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
                               value="{{ old('ticket_quantity', 1) }}" required>
                        @error('ticket_quantity')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="price-preview" aria-live="polite">
                    <span>Total harga ilustratif</span>
                    <strong id="price_total">Rp 2.750.000</strong>
                </div>

                <div class="edit-actions">
                    <a class="btn-outline-rose" href="{{ route('admin.registrations.index') }}">Batal</a>
                    <button class="btn btn-rose" type="submit">Simpan ke Database <span aria-hidden="true">↗</span></button>
                </div>
            </form>
        </section>
    </main>
@endsection
