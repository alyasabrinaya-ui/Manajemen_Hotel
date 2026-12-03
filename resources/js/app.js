const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

// ==========================================
// PESAN SUKSES OTOMATIS MENGHILANG
// ==========================================

document.querySelectorAll('[data-auto-dismiss]').forEach((notice) => {
    setTimeout(() => {
        notice.style.transition = 'opacity 300ms ease';
        notice.style.opacity = '0';

        setTimeout(() => {
            notice.remove();
        }, 300);
    }, 5000);
});

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
});

const statusLabel = {
    menunggu_pembayaran: 'Menunggu pembayaran',
    menunggu_konfirmasi: 'Menunggu konfirmasi',
    pembayaran_ditolak: 'Pembayaran ditolak',
    dikonfirmasi: 'Dikonfirmasi',
    check_in: 'Check-in',
    selesai: 'Selesai',
    dibatalkan: 'Dibatalkan',
    kedaluwarsa: 'Kedaluwarsa',
};

async function api(url, method = 'GET', payload) {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
        },
        body: payload ? JSON.stringify(payload) : undefined,
    });

    if (response.status === 204) return null;

    const result = await response.json().catch(() => ({}));

    if (response.ok) return result;

    const error = Object.values(result.errors ?? {}).flat().join(' ');

    if (response.status === 419) {
        throw new Error('Sesi berakhir. Muat ulang halaman, lalu coba lagi.');
    }

    if (response.status === 401) {
        throw new Error('Masuk kembali untuk melanjutkan.');
    }

    throw new Error(error || result.message || 'Permintaan gagal. Coba lagi.');
}

function inputData(form) {
    const data = Object.fromEntries(new FormData(form));

    delete data._token;
    delete data._method;

    return data;
}

function display(node, message, error = false) {
    if (!node) return;

    node.hidden = !message;
    node.classList.toggle('is-error', error);
    node.textContent = message;
}

function element(tag, content, className) {
    const node = document.createElement(tag);

    if (className) node.className = className;
    if (content) node.textContent = content;

    return node;
}

function formatDate(value) {
    if (!value) return '-';

    const [year, month, day] = value.split('-');

    return `${day}/${month}/${year}`;
}

// ==========================================
// DAFTAR RESERVASI
// ==========================================

const reservationPage = document.querySelector('[data-reservations]');

if (reservationPage) {
    const { endpoint } = reservationPage.dataset;

    const rows = reservationPage.querySelector('[data-reservation-rows]');
    const pager = reservationPage.querySelector('[data-reservation-pager]');
    const result = reservationPage.querySelector('[data-list-result]');
    const filter = reservationPage.querySelector('[data-reservation-filter]');
    const dialog = reservationPage.querySelector('[data-edit-dialog]');
    const editForm = reservationPage.querySelector('[data-edit-form]');

    const operasional = rows?.dataset.operasional === '1';

    let currentPage = 1;
    let loadVersion = 0;

    function fillRow(item) {
        const row = element('tr');
        row.classList.add('reservation-row');

        const nomorKamars = item.nomor_kamars?.length
            ? item.nomor_kamars.join(', ')
            : item.nomor_kamar ?? 'Belum ditetapkan';

        const sumber = item.sumber_pemesanan
            ? item.sumber_pemesanan.charAt(0).toUpperCase() + item.sumber_pemesanan.slice(1)
            : '-';

        const columns = [
            { label: 'Kode', value: item.kode_reservasi, className: 'reservation-code-cell' },
            ...(operasional ? [
                { label: 'Tamu', value: item.nama_tamu, className: 'reservation-guest-cell' },
                { label: 'Sumber', value: sumber, className: 'reservation-source-cell' },
            ] : []),
            { label: 'Kamar', value: `${nomorKamars} · ${item.tipe_kamar ?? '-'}`, className: 'reservation-room-cell' },
            { label: 'Periode', value: `${formatDate(item.tanggal_check_in)} – ${formatDate(item.tanggal_check_out)}`, className: 'reservation-period-cell' },
            { label: 'Total', value: rupiah.format(Number(item.total_harga ?? 0)), className: 'reservation-total-cell' },
        ];

        columns.forEach(({ label, value, className }) => {
            const cell = element('td', value ?? '-');
            cell.dataset.label = label;
            if (className) cell.classList.add(className);
            row.append(cell);
        });

        // Setelah bukti diunggah, tampil "Menunggu konfirmasi".
        const tampil = item.status_tampil ?? item.status;
        const status = element('td', '', 'reservation-status-cell');
        status.dataset.label = 'Status';

        status.append(
            element(
                'span',
                statusLabel[tampil] ?? tampil,
                `status status-${tampil === 'menunggu_konfirmasi' ? 'menunggu' : tampil}`
            )
        );

        // Hitung mundur batas pembayaran (dihitung dari sisa detik server).
        if (item.sisa_detik_pembayaran !== null && item.sisa_detik_pembayaran !== undefined && tampil !== 'menunggu_konfirmasi') {
            const hitung = element('div', '', 'countdown-inline');
            hitung.dataset.countdownInline = String(item.sisa_detik_pembayaran);
            status.append(hitung);
            mulaiCountdownInline(hitung);
        }

        const action = element('td', '', 'reservation-actions-cell');
        action.dataset.label = 'Tindakan';
        const links = element('div', '', 'reception-actions');

        const detail = element('a', 'Detail', 'button button-small button-outline reception-action-detail');
        detail.href = item.url;
        detail.setAttribute('aria-label', `Lihat detail reservasi ${item.kode_reservasi}`);
        links.append(detail);

        if (['menunggu_pembayaran', 'dikonfirmasi'].includes(item.status)) {
            if (operasional && editForm && dialog) {
                const edit = element(
                    'button',
                    'Ubah',
                    'button button-small button-gold reception-action-edit'
                );

                edit.type = 'button';
                edit.setAttribute('aria-label', `Ubah reservasi ${item.kode_reservasi}`);

                edit.addEventListener('click', () => {
                    editForm.action = `${endpoint}/${item.id}`;

                    for (const field of [
                        'kamar_id',
                        'jumlah_kamar',
                        'tanggal_check_in',
                        'tanggal_check_out',
                        'jumlah_tamu',
                        'permintaan_khusus',
                    ]) {
                        if (editForm.elements[field]) {
                            editForm.elements[field].value = item[field] ?? '';
                        }
                    }

                    // Isi ulang pilihan agar tidak ter-reset saat disimpan.
                    for (const field of ['sarapan', 'merokok', 'pakai_view']) {
                        if (editForm.elements[field]) {
                            editForm.elements[field].value = item[field] ? '1' : '0';
                        }
                    }

                    display(editForm.querySelector('[data-dialog-result]'), '');
                    dialog.showModal();
                });

                links.append(edit);
            }

            const cancel = element(
                'button',
                'Batalkan',
                'button button-small button-danger reception-action-cancel'
            );

            cancel.type = 'button';
            cancel.setAttribute('aria-label', `Batalkan reservasi ${item.kode_reservasi}`);

            cancel.addEventListener('click', async () => {
                if (!window.confirm('Batalkan reservasi ini?')) return;

                cancel.disabled = true;

                try {
                    await api(`${endpoint}/${item.id}`, 'DELETE');
                    await load(currentPage, 'Reservasi dibatalkan.');
                } catch (error) {
                    display(result, error.message, true);
                    cancel.disabled = false;
                }
            });

            links.append(cancel);
        }

        action.append(links);
        row.append(status, action);

        return row;
    }

    async function load(page = 1, message = '') {
        const version = ++loadVersion;

        const url = new URL(endpoint, window.location.origin);

        url.searchParams.set('page', page);

        if (filter?.value) {
            url.searchParams.set('status', filter.value);
        }

        display(result, message || 'Memuat reservasi...');

        try {
            const { data, meta } = await api(url);

            if (version !== loadVersion) return;

            if (page > meta.last_page) {
                await load(meta.last_page, message);
                return;
            }

            currentPage = meta.current_page;

            rows.replaceChildren(...data.map(fillRow));

            if (!data.length) {
                const row = element('tr');
                const cell = element('td', 'Tidak ada reservasi.');

                cell.colSpan = operasional ? 8 : 6;

                row.append(cell);
                rows.append(row);
            }

            pager?.replaceChildren();

            if (pager && meta.last_page > 1) {
                const previous = element(
                    'button',
                    'Sebelumnya',
                    'button button-small button-outline'
                );

                const next = element(
                    'button',
                    'Berikutnya',
                    'button button-small button-outline'
                );

                previous.disabled = currentPage <= 1;
                next.disabled = currentPage >= meta.last_page;

                previous.addEventListener('click', () => {
                    load(currentPage - 1);
                });

                next.addEventListener('click', () => {
                    load(currentPage + 1);
                });

                pager.append(
                    previous,
                    element('span', `${currentPage} / ${meta.last_page}`),
                    next
                );
            }

            display(result, message);
        } catch (error) {
            if (version === loadVersion) {
                display(result, error.message, true);
            }
        }
    }

    filter?.addEventListener('change', () => load());

    dialog?.querySelector('[data-close]')?.addEventListener('click', () => {
        dialog.close();
    });

    reservationPage.querySelectorAll('[data-reservation-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const editing = form === editForm;

            const button = event.submitter || form.querySelector('button');

            if (button) button.disabled = true;

            try {
                await api(
                    form.action,
                    editing ? 'PUT' : 'POST',
                    inputData(form)
                );

                if (editing) {
                    dialog?.close();
                } else {
                    form.reset();

                    const details = form.closest('details');

                    if (details) details.open = false;

                    if (filter) filter.value = '';
                }

                await load(
                    editing ? currentPage : 1,
                    editing
                        ? 'Reservasi diperbarui.'
                        : 'Reservasi walk-in tersimpan.'
                );
            } catch (error) {
                display(
                    editing
                        ? form.querySelector('[data-dialog-result]')
                        : result,
                    error.message,
                    true
                );
            } finally {
                if (button) button.disabled = false;
            }
        });
    });

    load();
}

// ==========================================
// RESERVASI ONLINE
// ==========================================

document.querySelectorAll('[data-quick-book]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = event.submitter || form.querySelector('button');

        const result = form.querySelector('.form-result');

        if (button) button.disabled = true;

        display(result, 'Menyimpan reservasi...');

        try {
            const { data } = await api(
                form.action,
                'POST',
                inputData(form)
            );

            display(result, 'Reservasi berhasil dibuat. ');

            const link = element(
                'a',
                'Lihat detail dan unggah bukti',
                'text-link'
            );

            link.href = data.url;

            result?.append(link);

            if (button) {
                button.textContent = 'Sudah dipesan';
            }
        } catch (error) {
            display(result, error.message, true);

            if (button) button.disabled = false;
        }
    });
});

// ==========================================
// PEMBATALAN RESERVASI
// ==========================================

const cancelForm = document.querySelector('[data-detail-cancel]');

cancelForm?.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (!window.confirm('Batalkan reservasi ini?')) return;

    const button = event.submitter || cancelForm.querySelector('button');

    const result = document.querySelector('[data-detail-result]');

    if (button) button.disabled = true;

    try {
        await api(cancelForm.action, 'DELETE');

        const status = document.querySelector('[data-detail-status]');

        if (status) {
            status.textContent = statusLabel.dibatalkan;
            status.className = 'status status-dibatalkan';
        }

        document.querySelector('[data-detail-actions]')?.replaceChildren();

        display(result, 'Reservasi dibatalkan.');
    } catch (error) {
        display(result, error.message, true);

        if (button) button.disabled = false;
    }
});

// ==========================================
// KONFIRMASI FORM
// ==========================================

document.querySelectorAll('[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// ==========================================
// CETAK HALAMAN
// ==========================================

document.querySelector('[data-print]')?.addEventListener('click', () => {
    window.print();
});

/* ------------------------------------------------------------------
   Arunika Grand Hotel: navigasi, countdown, galeri, kalender
   ------------------------------------------------------------------ */

// Menu mobile
document.querySelectorAll('[data-nav-toggle]').forEach((tombol) => {
    const menu = document.getElementById(tombol.getAttribute('aria-controls'));
    tombol.addEventListener('click', () => {
        const buka = menu.classList.toggle('terbuka');
        tombol.setAttribute('aria-expanded', String(buka));
    });
});

// Format sisa detik menjadi JJ:MM:SS
function formatSisa(detik) {
    const j = Math.floor(detik / 3600);
    const m = Math.floor((detik % 3600) / 60);
    const d = detik % 60;
    return [j, m, d].map((n) => String(n).padStart(2, '0')).join(':');
}

/**
 * Hitung mundur berbasis sisa detik dari server (bukan jam perangkat),
 * sehingga tidak terpengaruh jam komputer tamu yang salah. Saat habis,
 * halaman dimuat ulang agar status terbaru (kedaluwarsa) tampil.
 */
function jalankanCountdown(sisaAwal, perbarui, saatHabis) {
    const mulai = performance.now();
    const tick = () => {
        const sisa = Math.max(0, sisaAwal - Math.floor((performance.now() - mulai) / 1000));
        perbarui(sisa);
        if (sisa <= 0) {
            clearInterval(timer);
            saatHabis?.();
        }
    };
    const timer = setInterval(tick, 1000);
    tick();
}

function mulaiCountdownInline(node) {
    jalankanCountdown(
        parseInt(node.dataset.countdownInline, 10),
        (sisa) => { node.textContent = sisa > 0 ? `Bayar dalam ${formatSisa(sisa)}` : 'Waktu pembayaran habis'; }
    );
}

document.querySelectorAll('[data-countdown]').forEach((kotak) => {
    const waktu = kotak.querySelector('[data-countdown-time]');
    const catatan = kotak.querySelector('[data-countdown-note]');
    jalankanCountdown(
        parseInt(kotak.dataset.countdown, 10),
        (sisa) => {
            waktu.textContent = formatSisa(sisa);
            kotak.classList.toggle('mendesak', sisa > 0 && sisa <= 600);
            if (sisa <= 0) {
                kotak.classList.add('habis');
                if (catatan) catatan.textContent = 'Waktu pembayaran habis. Halaman dimuat ulang...';
            }
        },
        () => setTimeout(() => window.location.reload(), 1500)
    );
});

// Galeri foto kamar
document.querySelectorAll('[data-galeri]').forEach((galeri) => {
    const foto = JSON.parse(galeri.dataset.galeri);
    const utama = galeri.querySelector('[data-galeri-utama]');
    const keterangan = galeri.querySelector('[data-galeri-keterangan]');
    const thumbs = [...galeri.querySelectorAll('[data-galeri-thumb]')];
    let indeks = 0;

    const tampil = (i) => {
        indeks = (i + foto.length) % foto.length;
        utama.src = foto[indeks].url;
        utama.alt = foto[indeks].keterangan;
        if (keterangan) keterangan.textContent = foto[indeks].keterangan;
        thumbs.forEach((t, n) => t.setAttribute('aria-current', String(n === indeks)));
    };

    thumbs.forEach((t, n) => t.addEventListener('click', () => tampil(n)));
    galeri.querySelector('[data-galeri-prev]')?.addEventListener('click', () => tampil(indeks - 1));
    galeri.querySelector('[data-galeri-next]')?.addEventListener('click', () => tampil(indeks + 1));
    tampil(0);
});

// Kalender ketersediaan
const labelKalender = {
    tersedia: 'Tersedia',
    terbatas: 'Ketersediaan terbatas',
    penuh: 'Penuh',
    tidak_dapat_dipesan: 'Tidak dapat dipesan',
};

document.querySelectorAll('[data-kalender]').forEach((root) => {
    const endpoint = root.dataset.endpoint;
    const urlCari = root.dataset.cari;
    const bolehPesan = root.dataset.bolehPesan === '1';
    const grid = root.querySelector('[data-kal-grid]');
    const judul = root.querySelector('[data-kal-bulan]');
    const info = root.querySelector('[data-kal-info]');
    const pilihTipe = root.querySelector('[data-kal-tipe]');
    const prev = root.querySelector('[data-kal-prev]');
    const next = root.querySelector('[data-kal-next]');
    const hariNama = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    const formatBulan = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' });
    const formatTanggal = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

    const sekarang = new Date();
    let tahun = sekarang.getFullYear();
    let bulan = sekarang.getMonth(); // 0-11
    const batasAwal = { tahun, bulan };
    const batasAkhir = new Date(tahun, bulan + 12, 1);
    let permintaan = 0;

    const kunciBulan = () => `${tahun}-${String(bulan + 1).padStart(2, '0')}`;

    async function muat() {
        const saya = ++permintaan;
        grid.classList.add('kal-loading');
        judul.textContent = formatBulan.format(new Date(tahun, bulan, 1));
        prev.disabled = tahun === batasAwal.tahun && bulan === batasAwal.bulan;
        next.disabled = new Date(tahun, bulan + 1, 1) > batasAkhir;

        const query = new URLSearchParams({ bulan: kunciBulan() });
        if (pilihTipe?.value) query.set('tipe_kamar_id', pilihTipe.value);

        try {
            const respons = await fetch(`${endpoint}?${query}`, { headers: { Accept: 'application/json' } });
            if (!respons.ok) throw new Error('gagal');
            const data = await respons.json();
            if (saya !== permintaan) return;
            gambar(data.hari);
        } catch (e) {
            grid.replaceChildren();
            const galat = element('p', 'Kalender gagal dimuat. Coba muat ulang halaman.', 'kal-error');
            grid.append(galat);
        } finally {
            if (saya === permintaan) grid.classList.remove('kal-loading');
        }
    }

    function gambar(hari) {
        grid.replaceChildren();
        hariNama.forEach((n) => grid.append(element('div', n, 'kal-hdr')));

        // Kalender dimulai Senin: getDay() 0=Min → geser.
        const geser = (new Date(tahun, bulan, 1).getDay() + 6) % 7;
        for (let i = 0; i < geser; i++) grid.append(element('div', '', 'kal-hari kosong'));

        const lokalHariIni = `${sekarang.getFullYear()}-${String(sekarang.getMonth() + 1).padStart(2, '0')}-${String(sekarang.getDate()).padStart(2, '0')}`;

        hari.forEach((h) => {
            const tgl = parseInt(h.tanggal.slice(8), 10);
            const sel = element('button', '', `kal-hari ${h.status}${h.tanggal === lokalHariIni ? ' hari-ini' : ''}`);
            sel.type = 'button';
            sel.append(String(tgl));
            if (h.status === 'tersedia' || h.status === 'terbatas') {
                sel.append(element('small', `${h.sisa} kamar`));
            } else if (h.status === 'penuh') {
                sel.append(element('small', 'Penuh'));
            }
            sel.setAttribute('aria-label', `${h.tanggal}: ${labelKalender[h.status]}`);
            sel.addEventListener('click', () => {
                grid.querySelectorAll('.dipilih').forEach((n) => n.classList.remove('dipilih'));
                sel.classList.add('dipilih');
                tampilInfo(h);
            });
            grid.append(sel);
        });
    }

    function tampilInfo(h) {
        info.replaceChildren();
        info.hidden = false;
        const tanggal = new Date(`${h.tanggal}T00:00:00`);
        const kiri = element('div');
        kiri.append(element('strong', formatTanggal.format(tanggal)));

        let teks;
        if (h.status === 'tidak_dapat_dipesan') {
            teks = h.total > 0 ? 'Tanggal ini tidak dapat dipesan (sudah lewat atau di luar jangka waktu pemesanan).' : 'Belum ada kamar yang dapat dipesan.';
        } else if (h.status === 'penuh') {
            teks = `Semua ${h.total} kamar terisi pada malam ini.`;
        } else {
            teks = `${h.sisa} dari ${h.total} kamar tersedia untuk menginap malam ini (${labelKalender[h.status].toLowerCase()}).`;
        }
        kiri.append(element('p', teks, 'muted'));
        info.append(kiri);

        if (bolehPesan && (h.status === 'tersedia' || h.status === 'terbatas')) {
            const keluar = new Date(tanggal);
            keluar.setDate(keluar.getDate() + 1);
            const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            const q = new URLSearchParams({ tanggal_check_in: h.tanggal, tanggal_check_out: iso(keluar), jumlah_tamu: '1', jumlah_kamar: '1' });
            if (pilihTipe?.value) q.set('tipe_kamar_id', pilihTipe.value);
            const tautan = element('a', 'Pesan mulai tanggal ini', 'button button-gold');
            tautan.href = `${urlCari}?${q}`;
            info.append(tautan);
        }
    }

    prev.addEventListener('click', () => { bulan--; if (bulan < 0) { bulan = 11; tahun--; } info.hidden = true; muat(); });
    next.addEventListener('click', () => { bulan++; if (bulan > 11) { bulan = 0; tahun++; } info.hidden = true; muat(); });
    pilihTipe?.addEventListener('change', () => { info.hidden = true; muat(); });

    muat();
});