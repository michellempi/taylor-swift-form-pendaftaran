@extends('layouts.app')

@section('title', 'Live Registrations · Supabase Realtime CRUD')

@section('content')
    <main class="crud-page">
        <div class="crud-header">
            <div>
                <p class="eyebrow"><span class="eyebrow-star">✳</span> Supabase BaaS · CRUD &amp; Realtime DB</p>
                <h1>Live ticket <em>registrations.</em></h1>
                <p class="crud-subtitle">
                    Monitor pendaftaran tiket konser secara langsung tanpa perlu me-refresh halaman.
                </p>
            </div>
            <div class="crud-header-actions">
                <div class="realtime-badge" id="realtime_badge" data-status="connecting">
                    <span class="realtime-dot"></span>
                    <span id="realtime_label">
                        {{ $supabaseConfigured ? 'Connecting Realtime…' : 'Local Fallback Mode' }}
                    </span>
                </div>
                <a class="btn btn-rose" href="{{ route('registrations.create') }}">
                    + Add registration
                </a>
            </div>
        </div>

        @if (! $supabaseConfigured)
            <div class="alert alert-warning form-alert mb-4" role="alert">
                <strong>Mode Lokal Aktif:</strong> Isi <code>SUPABASE_URL</code> dan <code>SUPABASE_KEY</code> di file <code>.env</code> untuk mengaktifkan koneksi ke Supabase PostgreSQL, Realtime Channel (<code>realtime-registrations</code>), dan Supabase Auth.
            </div>
        @endif

        @if ($errorMessage)
            <div class="alert alert-danger form-alert mb-4" role="alert">
                <strong>Supabase Error:</strong> {{ $errorMessage }}
            </div>
        @endif

        @if ($errors->has('supabase'))
            <div class="alert alert-danger form-alert mb-4" role="alert">
                <strong>Error:</strong> {{ $errors->first('supabase') }}
            </div>
        @endif

        <section class="filter-bar" aria-label="Filter and sort registrations">
            <form method="GET" action="{{ route('registrations.index') }}" id="filter_form" class="filter-grid">
                <div>
                    <label class="form-label" for="filter_search">Search name / email</label>
                    <input class="form-control" id="filter_search" name="search" type="search"
                           value="{{ $searchQuery }}" placeholder="e.g. Taylor or fan@example.com">
                </div>
                <div>
                    <label class="form-label" for="filter_category">Filter ticket tier</label>
                    <select class="form-select" id="filter_category" name="category">
                        <option value="">All ticket tiers</option>
                        @foreach ($ticketCategories as $key => $category)
                            <option value="{{ $key }}" @selected($selectedCategory === $key)>
                                {{ $category['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="filter_sort">Sort by</label>
                    <select class="form-select" id="filter_sort" name="sort">
                        <option value="newest" @selected($selectedSort === 'newest')>Newest first</option>
                        <option value="oldest" @selected($selectedSort === 'oldest')>Oldest first</option>
                        <option value="quantity_desc" @selected($selectedSort === 'quantity_desc')>Most tickets</option>
                        <option value="price_desc" @selected($selectedSort === 'price_desc')>Highest tier price</option>
                    </select>
                </div>
                <div class="filter-buttons">
                    <button class="btn btn-rose" type="submit">Apply</button>
                    <a class="btn-outline-rose" href="{{ route('registrations.index') }}">Reset</a>
                </div>
            </form>
        </section>

        @if (! session()->has('supabase_access_token'))
            <div class="auth-hint-bar">
                <span>🔒 Login dengan akun Supabase diperlukan untuk melakukan <strong>Edit (Update)</strong> atau <strong>Delete</strong> data tiket.</span>
                <a href="{{ route('auth.login') }}">Login sekarang →</a>
            </div>
        @endif

        <div id="realtime_toast" class="realtime-toast" hidden aria-live="polite"></div>

        <section class="table-card" aria-label="Registrations list">
            <div class="table-responsive">
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Attendee</th>
                            <th>Phone</th>
                            <th>Ticket Tier</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="registrations_tbody">
                        @forelse ($registrations as $item)
                            <tr data-id="{{ $item['id'] }}">
                                <td class="id-cell">#{{ $item['id'] }}</td>
                                <td>
                                    <strong>{{ $item['full_name'] }}</strong>
                                    <span class="sub-cell">{{ $item['email'] }}</span>
                                </td>
                                <td>{{ $item['phone'] }}</td>
                                <td>
                                    <span class="tier-pill tier-{{ $item['ticket_category'] }}">
                                        {{ $item['ticket_category_label'] }}
                                    </span>
                                </td>
                                <td class="text-center">{{ $item['ticket_quantity'] }}</td>
                                <td class="text-end fw-semibold">
                                    Rp {{ number_format((int) $item['total_price'], 0, ',', '.') }}
                                </td>
                                <td class="text-end actions-cell">
                                    <a class="action-btn action-view" href="{{ route('registrations.show', $item['id']) }}">View</a>
                                    @if (session()->has('supabase_access_token'))
                                        <a class="action-btn action-edit" href="{{ route('registrations.edit', $item['id']) }}">Edit</a>
                                        <form method="POST" action="{{ route('registrations.destroy', $item['id']) }}" class="d-inline"
                                              onsubmit="return confirm('Hapus pendaftaran tiket #{{ $item['id'] }} atas nama {{ addslashes((string) $item['full_name']) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="action-btn action-delete">Delete</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr id="empty_row">
                                <td colspan="7" class="empty-state">
                                    Belum ada pendaftaran tiket yang cocok. Klik <strong>+ Add registration</strong> untuk mencoba fitur Create!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
@endsection

@push('scripts')
    @if ($supabaseConfigured)
        <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
    @endif
    <script>
        window.CONCERT_REALTIME_CONFIG = {
            supabaseConfigured: @json($supabaseConfigured),
            supabaseUrl: @json($supabaseUrl),
            supabaseKey: @json($supabaseKey),
            supabaseTable: @json($supabaseTable),
            apiUrl: @json(route('api.registrations.index')),
            baseWebUrl: @json(url('/registrations')),
            isAuthenticated: @json(session()->has('supabase_access_token')),
            csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || '',
        };
    </script>
    <script src="{{ asset('js/realtime-registrations.js') }}?v={{ filemtime(public_path('js/realtime-registrations.js')) }}" defer></script>
@endpush
