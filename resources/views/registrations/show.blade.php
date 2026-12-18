@extends('layouts.app')

@section('title', 'Registration #' . $registration['id'] . ' · Concert Night')

@section('content')
    <main class="confirmation-page">
        <div class="confirmation-card">
            <div class="confirmation-icon" aria-hidden="true">✳</div>
            <p class="eyebrow">Ticket Registration Detail</p>
            <h1>REG-{{ str_pad((string) $registration['id'], 6, '0', STR_PAD_LEFT) }}</h1>
            <p class="confirmation-copy">
                Detail pendaftaran tiket konser untuk <strong>{{ $registration['full_name'] }}</strong>.
            </p>
            <div class="confirmation-details">
                <div><span>FULL NAME</span><strong>{{ $registration['full_name'] }}</strong></div>
                <div><span>EMAIL</span><strong>{{ $registration['email'] }}</strong></div>
                <div><span>PHONE</span><strong>{{ $registration['phone'] }}</strong></div>
                <div><span>TICKET TIER</span><strong>{{ $ticketCategory['label'] }} × {{ $registration['ticket_quantity'] }}</strong></div>
                <div><span>UNIT PRICE</span><strong>Rp {{ number_format((int) $registration['unit_price'], 0, ',', '.') }}</strong></div>
                <div><span>TOTAL PRICE</span><strong>Rp {{ number_format((int) $registration['unit_price'] * (int) $registration['ticket_quantity'], 0, ',', '.') }}</strong></div>
            </div>
            <div class="confirmation-actions">
                <a class="btn-outline-rose" href="{{ route('registrations.index') }}">← Back to list</a>
                @if (session()->has('supabase_access_token'))
                    <a class="btn btn-rose" href="{{ route('registrations.edit', $registration['id']) }}">Edit registration</a>
                @endif
            </div>
        </div>
    </main>
@endsection
