@extends('layouts.admin')

@section('title', 'Dashboard Admin · Realtime CRUD Tiket Konser')

@section('content')
    <main class="crud-page">
        <div class="crud-header">
            <div>
                <p class="eyebrow"><span class="eyebrow-star">✳</span> Admin Dashboard · Supabase Realtime CRUD</p>
                <h1>Manajemen Tiket <em>Konser.</em></h1>
                <p class="crud-subtitle">
                    Halaman khusus panitia untuk memantau pendaftaran masuk secara real-time, menambah, mengubah, dan menghapus data tiket.
                </p>
            </div>
            <div class="crud-header-actions">
                <div class="realtime-badge" id="realtime_badge" data-status="connecting">
                    <span class="realtime-dot"></span>
                    <span id="realtime_label">
                        {{ $supabaseConfigured ? 'Connecting Realtime…' : 'Local Fallback Mode' }}
                    </span>
                </div>
                <a class="btn btn-rose" href="{{ route('admin.registrations.create') }}">
                    + Tambah Pendaftar
                </a>
            </div>
        </div>

        <section class="admin-stats-grid" aria-label="Ringkasan statistik tiket">
            <article class="admin-stat-card">
                <span class="admin-stat-label">TOTAL PENDAFTAR</span>
                <strong class="admin-stat-value" id="stat_total_registrations">{{ $stats['total_registrations'] }}</strong>
                <small>Data registrasi aktif</small>
            </article>
            <article class="admin-stat-card">
                <span class="admin-stat-label">TOTAL TIKET DIPESAN</span>
                <strong class="admin-stat-value" id="stat_total_tickets">{{ $stats['total_tickets'] }}</strong>
                <small>Akumulasi kuantitas tiket</small>
            </article>
            <article class="admin-stat-card">
                <span class="admin-stat-label">ESTIMASI NILAI (DEMO)</span>
                <strong class="admin-stat-value" id="stat_total_amount">Rp {{ number_format($stats['total_amount'], 0, ',', '.') }}</strong>
                <small>Total ilustratif seluruh tier</small>
            </article>
        </section>

        @if (! $supabaseConfigured)
            <div class="alert alert-warning form-alert mb-4" role="alert">
                <strong>Mode Lokal Aktif:</strong> Isi <code>SUPABASE_URL</code> dan <code>SUPABASE_KEY</code> di file <code>.env</code> untuk mengaktifkan koneksi ke Supabase PostgreSQL &amp; Realtime Channel (<code>realtime-registrations</code>).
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

        <section class="filter-bar" aria-label="Filter dan urutkan pendaftaran">
            <form method="GET" action="{{ route('admin.registrations.index') }}" id="filter_form" class="filter-grid">
                <div>
                    <label class="form-label" for="filter_search">Cari nama / email</label>
                    <input class="form-control" id="filter_search" name="search" type="search"
                           value="{{ $searchQuery }}" placeholder="Contoh: Taylor atau fan@example.com">
                </div>
                <div>
                    <label class="form-label" for="filter_category">Filter kategori tiket</label>
                    <select class="form-select" id="filter_category" name="category">
                        <option value="">Semua kategori</option>
                        @foreach ($ticketCategories as $key => $category)
                            <option value="{{ $key }}" @selected($selectedCategory === $key)>
                                {{ $category['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="filter_sort">Urutkan</label>
                    <select class="form-select" id="filter_sort" name="sort">
                        <option value="newest" @selected($selectedSort === 'newest')>Terbaru</option>
                        <option value="oldest" @selected($selectedSort === 'oldest')>Terlama</option>
                        <option value="quantity_desc" @selected($selectedSort === 'quantity_desc')>Jumlah tiket terbanyak</option>
                        <option value="price_desc" @selected($selectedSort === 'price_desc')>Harga tier tertinggi</option>
                    </select>
                </div>
                <div class="filter-buttons">
                    <button class="btn btn-rose" type="submit">Filter</button>
                    <a class="btn-outline-rose" href="{{ route('admin.registrations.index') }}">Reset</a>
                </div>
            </form>
        </section>

        <div id="realtime_toast" class="realtime-toast" hidden aria-live="polite"></div>

        <section class="table-card" aria-label="Tabel data pendaftaran tiket">
            <div class="table-responsive">
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pendaftar</th>
                            <th>No. Telepon</th>
                            <th>Kategori Tiket</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Aksi CRUD</th>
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
                                    <a class="action-btn action-view" href="{{ route('admin.registrations.show', $item['id']) }}">Detail</a>
                                    <a class="action-btn action-edit" href="{{ route('admin.registrations.edit', $item['id']) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.registrations.destroy', $item['id']) }}" class="d-inline"
                                          onsubmit="return confirm('Hapus pendaftaran tiket #{{ $item['id'] }} atas nama {{ addslashes((string) $item['full_name']) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action-btn action-delete">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr id="empty_row">
                                <td colspan="7" class="empty-state">
                                    Belum ada pendaftaran tiket yang cocok. Klik <strong>+ Tambah Pendaftar</strong> atau isi form dari Halaman Pengunjung!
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
            baseAdminUrl: @json(url('/admin/registrations')),
            csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || '',
        };
    </script>
    <script src="{{ asset('js/realtime-registrations.js') }}?v={{ filemtime(public_path('js/realtime-registrations.js')) }}" defer></script>
@endpush
