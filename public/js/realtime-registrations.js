(() => {
    const config = window.CONCERT_REALTIME_CONFIG;
    if (!config) {
        return;
    }

    const tbody = document.getElementById('registrations_tbody');
    const badge = document.getElementById('realtime_badge');
    const badgeLabel = document.getElementById('realtime_label');
    const toast = document.getElementById('realtime_toast');
    const searchInput = document.getElementById('filter_search');
    const categorySelect = document.getElementById('filter_category');
    const sortSelect = document.getElementById('filter_sort');

    const statRegistrations = document.getElementById('stat_total_registrations');
    const statTickets = document.getElementById('stat_total_tickets');
    const statAmount = document.getElementById('stat_total_amount');

    const escapeHtml = (value) => {
        const div = document.createElement('div');
        div.textContent = String(value ?? '');
        return div.innerHTML;
    };

    const formatRupiah = (amount) =>
        'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(amount) || 0);

    const showToast = (message) => {
        if (!toast) {
            return;
        }
        toast.textContent = message;
        toast.hidden = false;
        clearTimeout(window.__concertToastTimer);
        window.__concertToastTimer = setTimeout(() => {
            toast.hidden = true;
        }, 4000);
    };

    const updateStats = (items) => {
        if (!Array.isArray(items)) {
            return;
        }

        let totalTickets = 0;
        let totalAmount = 0;

        items.forEach((item) => {
            totalTickets += Number(item.ticket_quantity) || 0;
            totalAmount += Number(item.total_price) || 0;
        });

        if (statRegistrations) {
            statRegistrations.textContent = String(items.length);
        }
        if (statTickets) {
            statTickets.textContent = String(totalTickets);
        }
        if (statAmount) {
            statAmount.textContent = formatRupiah(totalAmount);
        }
    };

    const renderRows = (items) => {
        if (!tbody) {
            return;
        }

        updateStats(items);

        if (!Array.isArray(items) || items.length === 0) {
            tbody.innerHTML = `
                <tr id="empty_row">
                    <td colspan="7" class="empty-state">
                        Belum ada pendaftaran tiket yang cocok. Klik <strong>+ Tambah Pendaftar</strong> atau isi form dari Halaman Pengunjung!
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = items.map((item) => {
            const id = escapeHtml(item.id);
            const fullName = escapeHtml(item.full_name);
            const email = escapeHtml(item.email);
            const phone = escapeHtml(item.phone);
            const categorySlug = escapeHtml(item.ticket_category);
            const categoryLabel = escapeHtml(item.ticket_category_label || item.ticket_category);
            const quantity = escapeHtml(item.ticket_quantity);
            const total = escapeHtml(formatRupiah(item.total_price));

            return `
                <tr data-id="${id}">
                    <td class="id-cell">#${id}</td>
                    <td>
                        <strong>${fullName}</strong>
                        <span class="sub-cell">${email}</span>
                    </td>
                    <td>${phone}</td>
                    <td>
                        <span class="tier-pill tier-${categorySlug}">${categoryLabel}</span>
                    </td>
                    <td class="text-center">${quantity}</td>
                    <td class="text-end fw-semibold">${total}</td>
                    <td class="text-end actions-cell">
                        <a class="action-btn action-view" href="${config.baseAdminUrl}/${id}">Detail</a>
                        <a class="action-btn action-edit" href="${config.baseAdminUrl}/${id}/edit">Edit</a>
                        <button type="button" class="action-btn action-delete" data-delete-id="${id}" data-delete-name="${fullName}">Delete</button>
                    </td>
                </tr>
            `;
        }).join('');
    };

    const fetchRegistrations = async () => {
        const params = new URLSearchParams();
        if (searchInput?.value) {
            params.set('search', searchInput.value);
        }
        if (categorySelect?.value) {
            params.set('category', categorySelect.value);
        }
        if (sortSelect?.value) {
            params.set('sort', sortSelect.value);
        }

        const url = params.toString() ? `${config.apiUrl}?${params.toString()}` : config.apiUrl;
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            return;
        }

        const data = await response.json();
        renderRows(data);
    };

    tbody?.addEventListener('click', async (event) => {
        const deleteBtn = event.target.closest('[data-delete-id]');
        if (!deleteBtn) {
            return;
        }

        const id = deleteBtn.getAttribute('data-delete-id');
        const name = deleteBtn.getAttribute('data-delete-name');
        if (!window.confirm(`Hapus pendaftaran tiket #${id} atas nama ${name}?`)) {
            return;
        }

        const response = await fetch(`${config.apiUrl}/${id}`, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': config.csrfToken,
            },
        });

        if (response.ok) {
            showToast(`✦ Pendaftaran tiket #${id} berhasil dihapus.`);
            await fetchRegistrations();
        } else {
            alert('Gagal menghapus pendaftaran tiket.');
        }
    });

    if (!config.supabaseConfigured || !window.supabase) {
        return;
    }

    const client = window.supabase.createClient(config.supabaseUrl, config.supabaseKey, {
        realtime: {
            params: {
                eventsPerSecond: 10,
            },
        },
    });

    client
        .channel('realtime-registrations')
        .on(
            'postgres_changes',
            { event: '*', schema: 'public', table: config.supabaseTable },
            async (payload) => {
                console.log('Realtime Event:', payload.eventType, payload);
                const attendee = payload.new?.full_name || payload.old?.full_name || `#${payload.new?.id || payload.old?.id || ''}`;
                showToast(`✦ Realtime ${payload.eventType}: data tiket ${attendee} ter-update otomatis!`);
                await fetchRegistrations();
            }
        )
        .subscribe((status) => {
            console.log('Supabase channel status:', status);
            if (!badge || !badgeLabel) {
                return;
            }

            if (status === 'SUBSCRIBED') {
                badge.dataset.status = 'live';
                badgeLabel.textContent = 'Supabase Realtime Live';
            } else if (status === 'CHANNEL_ERROR' || status === 'TIMED_OUT') {
                badge.dataset.status = 'error';
                badgeLabel.textContent = 'Realtime Disconnected';
            }
        });
})();
