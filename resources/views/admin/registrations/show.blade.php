@extends('layouts.admin')

@section('title', 'Detail Tiket #' . $registration['id'] . ' · Admin Portal')

@section('content')
    <main class="confirmation-page">
        <div class="confirmation-card">
            <div class="confirmation-icon" aria-hidden="true">✳</div>
            <p class="eyebrow">Admin Read Detail · Supabase CRUD</p>
            <h1>REG-{{ str_pad((string) $registration['id'], 6, '0', STR_PAD_LEFT) }}</h1>
            <p class="confirmation-copy">
                Data lengkap pendaftaran tiket atas nama <strong>{{ $registration['full_name'] }}</strong>.
            </p>
            <div class="confirmation-details">
                <div><span>ID DATABASE</span><strong>#{{ $registration['id'] }}</strong></div>
                <div><span>NAMA LENGKAP</span><strong>{{ $registration['full_name'] }}</strong></div>
                <div><span>EMAIL</span><strong>{{ $registration['email'] }}</strong></div>
                <div><span>NO. TELEPON</span><strong>{{ $registration['phone'] }}</strong></div>
                <div><span>KATEGORI TIKET</span><strong>{{ $ticketCategory['label'] }} × {{ $registration['ticket_quantity'] }}</strong></div>
                <div><span>HARGA SATUAN</span><strong>Rp {{ number_format((int) $registration['unit_price'], 0, ',', '.') }}</strong></div>
                <div><span>TOTAL HARGA</span><strong>Rp {{ number_format((int) $registration['unit_price'] * (int) $registration['ticket_quantity'], 0, ',', '.') }}</strong></div>
            </div>
            <div class="confirmation-actions">
                <a class="btn-outline-rose" href="{{ route('admin.registrations.index') }}">← Kembali ke Dashboard</a>
                <a class="btn btn-rose" href="{{ route('admin.registrations.edit', $registration['id']) }}">Edit Data Ini</a>
                <form method="POST" action="{{ route('admin.registrations.destroy', $registration['id']) }}" class="d-inline"
                      onsubmit="return confirm('Yakin ingin menghapus data tiket #{{ $registration['id'] }}?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger-outline">Hapus</button>
                </form>
            </div>
        </div>
    </main>
@endsection
