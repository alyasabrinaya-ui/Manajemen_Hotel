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

    // Hitung mundur di salah satu baris habis: muat ulang daftar supaya
    // reservasi yang dibatalkan otomatis langsung tampil berstatus batal.
    document.addEventListener('countdown:habis', () => {
        load(currentPage, 'Waktu pembayaran habis. Reservasi dibatalkan otomatis.');
    });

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
 * server langsung membatalkan reservasi (status kedaluwarsa) begitu halaman
 * dimuat ulang, jadi halaman cukup dimuat ulang satu kali.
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
    const awal = parseInt(node.dataset.countdownInline, 10);

    jalankanCountdown(
        awal,
        (sisa) => { node.textContent = sisa > 0 ? `Bayar dalam ${formatSisa(sisa)}` : 'Waktu pembayaran habis, reservasi dibatalkan'; },
        // Hanya bila hitung mundur benar-benar berjalan di layar ini.
        () => { if (awal > 0) document.dispatchEvent(new CustomEvent('countdown:habis')); }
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
                if (catatan) catatan.textContent = 'Waktu pembayaran habis. Reservasi dibatalkan otomatis.';
            }
        },
        () => {
            // Muat ulang sekali agar status "kedaluwarsa" tampil. Penjaga ini
            // mencegah reload berulang bila server belum sempat memperbarui.
            const kunci = `countdown-reload:${window.location.pathname}`;
            let terakhir = 0;
            try { terakhir = parseInt(sessionStorage.getItem(kunci) || '0', 10); } catch (e) { /* abaikan */ }
            if (Date.now() - terakhir < 15000) return;
            try { sessionStorage.setItem(kunci, String(Date.now())); } catch (e) { /* abaikan */ }
            window.location.reload();
        }
    );
});

// Menu atas di beranda: "Kamar & Suite" atau "Kalender" menyala sesuai bagian yang dibuka.
(() => {
    const tautan = [...document.querySelectorAll('[data-nav-hash]')];
    if (!tautan.length) return;
    const sinkron = () => {
        const sasaran = window.location.hash === '#kalender' ? 'kalender' : 'katalog';
        tautan.forEach((a) => {
            if (a.dataset.navHash === sasaran) a.setAttribute('aria-current', 'page');
            else a.removeAttribute('aria-current');
        });
    };
    sinkron();
    window.addEventListener('hashchange', sinkron);
})();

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

// Hormati pengguna yang mematikan animasi di perangkatnya.
const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Kalender ketersediaan
const labelKalender = {
    tersedia: 'Tersedia',
    terbatas: 'Ketersediaan terbatas',
    penuh: 'Penuh',
    tidak_dapat_dipesan: 'Tidak dapat dipesan',
};

const isoLokal = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const dariIso = (t) => new Date(`${t}T00:00:00`);
const tambahHari = (t, n) => { const d = dariIso(t); d.setDate(d.getDate() + n); return isoLokal(d); };
const selisihHari = (a, b) => Math.round((dariIso(b) - dariIso(a)) / 86400000);

document.querySelectorAll('[data-kalender]').forEach((root) => {
    const endpoint = root.dataset.endpoint;
    const urlCari = root.dataset.cari;
    const bolehPesan = root.dataset.bolehPesan === '1';
    const maksMalam = parseInt(root.dataset.maksMalam || '30', 10);
    const grid = root.querySelector('[data-kal-grid]');
    const judul = root.querySelector('[data-kal-bulan]');
    const info = root.querySelector('[data-kal-info]');
    const pilihTipe = root.querySelector('[data-kal-tipe]');
    const prev = root.querySelector('[data-kal-prev]');
    const next = root.querySelector('[data-kal-next]');
    const hariNama = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    const formatBulan = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' });
    const formatTanggal = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    const formatSingkat = new Intl.DateTimeFormat('id-ID', { weekday: 'short', day: 'numeric', month: 'short' });

    const sekarang = new Date();
    let tahun = sekarang.getFullYear();
    let bulan = sekarang.getMonth(); // 0-11
    const batasAwal = { tahun, bulan };
    const batasAkhir = new Date(tahun, bulan + 12, 1);
    let permintaan = 0;
    let berpindah = false;

    // Pilihan rentang: klik pertama = check-in, klik kedua = check-out.
    let masuk = null;
    let keluar = null;
    const cache = new Map(); // "tipe|YYYY-MM" -> daftar hari

    const kunciBulan = () => `${tahun}-${String(bulan + 1).padStart(2, '0')}`;
    const kunciCache = (bln) => `${pilihTipe?.value || ''}|${bln}`;

    async function muat() {
        const saya = ++permintaan;
        grid.classList.add('kal-loading');
        judul.textContent = formatBulan.format(new Date(tahun, bulan, 1));
        judul.classList.remove('ganti');
        void judul.offsetWidth; // mulai ulang animasi judul bulan
        judul.classList.add('ganti');
        prev.disabled = tahun === batasAwal.tahun && bulan === batasAwal.bulan;
        next.disabled = new Date(tahun, bulan + 1, 1) > batasAkhir;

        const query = new URLSearchParams({ bulan: kunciBulan() });
        if (pilihTipe?.value) query.set('tipe_kamar_id', pilihTipe.value);

        try {
            const respons = await fetch(`${endpoint}?${query}`, { headers: { Accept: 'application/json' } });
            if (!respons.ok) throw new Error('gagal');
            const data = await respons.json();
            if (saya !== permintaan) return;
            cache.set(kunciCache(kunciBulan()), data.hari);
            gambar(data.hari);
        } catch (e) {
            grid.replaceChildren();
            const galat = element('p', 'Kalender gagal dimuat. Coba muat ulang halaman.', 'kal-error');
            grid.append(galat);
        } finally {
            if (saya === permintaan) grid.classList.remove('kal-loading');
        }
    }

    const statusTanggal = (t) => cache.get(kunciCache(t.slice(0, 7)))?.find((h) => h.tanggal === t)?.status ?? null;
    const bisaDipesan = (status) => status === 'tersedia' || status === 'terbatas';

    function gambar(hari) {
        grid.replaceChildren();
        hariNama.forEach((n) => grid.append(element('div', n, 'kal-hdr')));

        // Kalender dimulai Senin: getDay() 0=Min → geser.
        const geser = (new Date(tahun, bulan, 1).getDay() + 6) % 7;
        for (let i = 0; i < geser; i++) grid.append(element('div', '', 'kal-hari kosong'));

        const lokalHariIni = isoLokal(sekarang);

        hari.forEach((h, n) => {
            const tgl = parseInt(h.tanggal.slice(8), 10);
            const dapat = bisaDipesan(h.status);
            const sel = element('button', '', `kal-hari ${h.status}${h.tanggal === lokalHariIni ? ' hari-ini' : ''}`);
            sel.type = 'button';
            sel.dataset.tgl = h.tanggal;
            sel.style.setProperty('--i', String(Math.min(n, 31))); // jeda animasi bertahap
            sel.append(String(tgl));
            if (dapat) {
                sel.append(element('small', `${h.sisa} kamar`));
            } else if (h.status === 'penuh') {
                sel.append(element('small', 'Penuh'));
            }
            const petunjuk = bolehPesan
                ? (!masuk || keluar ? ' (klik untuk memilih check-in)' : ' (klik untuk memilih check-out)')
                : '';
            sel.setAttribute('aria-label', `${h.tanggal}: ${labelKalender[h.status]}${dapat || masuk ? petunjuk : ''}`);
            sel.addEventListener('click', () => pilih(h, sel));
            sel.addEventListener('mouseenter', () => { if (masuk && !keluar) tandai(h.tanggal); });
            sel.addEventListener('focus', () => { if (masuk && !keluar) tandai(h.tanggal); });
            grid.append(sel);
        });

        tandai();
    }

    // Beri penanda check-in, check-out, rentang, dan pratinjau saat kursor bergerak.
    function tandai(hover = null) {
        const ujung = keluar ?? (masuk && hover && hover > masuk ? hover : null);
        grid.querySelectorAll('.kal-hari[data-tgl]').forEach((sel) => {
            const t = sel.dataset.tgl;
            const adaMasuk = t === masuk;
            const adaKeluar = t === keluar;
            const dalam = Boolean(masuk && ujung && t > masuk && t < ujung);

            sel.classList.toggle('cek-in', adaMasuk);
            sel.classList.toggle('cek-out', adaKeluar);
            sel.classList.toggle('dalam-rentang', dalam && Boolean(keluar));
            sel.classList.toggle('pratinjau', dalam && !keluar);
            sel.classList.toggle('pratinjau-akhir', !keluar && ujung === t && t !== masuk);

            if (adaMasuk) sel.dataset.peran = 'Check-in';
            else if (adaKeluar) sel.dataset.peran = 'Check-out';
            else delete sel.dataset.peran;

            if (dalam && masuk) sel.style.setProperty('--r', String(Math.min(selisihHari(masuk, t), 30)));
        });
    }

    function pop(t) {
        if (kurangiGerak) return;
        const sel = grid.querySelector(`[data-tgl="${t}"]`);
        if (!sel) return;
        sel.classList.remove('pop');
        void sel.offsetWidth;
        sel.classList.add('pop');
    }

    function periksaRentang(dari, sampai) {
        const malam = selisihHari(dari, sampai);
        if (malam > maksMalam) return `Lama menginap maksimal ${maksMalam} malam.`;

        for (let i = 0; i < malam; i++) {
            const t = tambahHari(dari, i);
            const status = statusTanggal(t);
            if (status === 'penuh' || status === 'tidak_dapat_dipesan') {
                return `${formatSingkat.format(dariIso(t))} sudah penuh atau tidak dapat dipesan. Pilih tanggal check-out lebih awal atau rentang lain.`;
            }
        }

        return null;
    }

    function pilih(h, sel) {
        // Tanpa hak memesan (admin): hanya lihat info ketersediaan.
        if (!bolehPesan) {
            grid.querySelectorAll('.dipilih').forEach((n) => n.classList.remove('dipilih'));
            sel.classList.add('dipilih');
            tampilInfo(h);
            return;
        }

        const dapat = bisaDipesan(h.status);

        // Klik pertama (atau mengulang): tanggal ini menjadi check-in.
        const mulaiBaru = !masuk || keluar || h.tanggal <= masuk;
        if (mulaiBaru) {
            if (!dapat) { tampilInfo(h); return; }
            masuk = h.tanggal;
            keluar = null;
            tandai();
            pop(masuk);
            tampilPilihan();
            return;
        }

        // Klik kedua: tanggal ini menjadi check-out.
        const galat = periksaRentang(masuk, h.tanggal);
        if (galat) { tampilPilihan(galat); return; }

        keluar = h.tanggal;
        tandai();
        pop(keluar);
        tampilPilihan();
        lanjut();
    }

    function tampilPilihan(galat = null) {
        if (!info) return;
        if (!masuk) { info.hidden = true; return; }

        info.replaceChildren();
        info.hidden = false;
        info.classList.toggle('is-error', Boolean(galat));

        const kiri = element('div', '', 'kal-ringkas');
        const bagian = (label, nilai, aktif) => {
            const kotak = element('div', '', `kal-ringkas-item${aktif ? ' aktif' : ''}`);
            kotak.append(element('span', label), element('strong', nilai));
            return kotak;
        };
        kiri.append(
            bagian('Check-in', formatSingkat.format(dariIso(masuk)), true),
            element('span', '→', 'kal-panah'),
            bagian('Check-out', keluar ? formatSingkat.format(dariIso(keluar)) : 'Pilih tanggal', Boolean(keluar))
        );
        if (keluar) kiri.append(element('span', `${selisihHari(masuk, keluar)} malam`, 'kal-malam'));
        info.append(kiri);

        const kanan = element('div', '', 'inline-group');
        if (galat) {
            info.append(element('p', galat, 'kal-galat'));
        } else if (!keluar) {
            info.append(element('p', 'Sekarang klik tanggal check-out.', 'muted'));
        }
        if (keluar) {
            const cari = element('button', 'Lihat kamar tersedia →', 'button button-gold button-small');
            cari.type = 'button';
            cari.addEventListener('click', () => lanjut(true));
            kanan.append(cari);
        }
        const ulang = element('button', 'Ulangi', 'button button-outline button-small');
        ulang.type = 'button';
        ulang.addEventListener('click', () => { masuk = null; keluar = null; tandai(); tampilPilihan(); });
        kanan.append(ulang);
        info.append(kanan);
    }

    /**
     * Arahkan langsung ke daftar kamar yang tersedia untuk rentang yang dipilih.
     * Jumlah tamu/kamar dibawa dari form pencarian di halaman ini bila ada.
     * Sarapan dan preferensi smoking dipilih nanti pada form reservasi.
     */
    function lanjut(segera = false) {
        if (berpindah || !masuk || !keluar) return;
        berpindah = true;

        const pathCari = new URL(urlCari, window.location.origin).pathname;
        const formCari = [...document.forms].find((f) => new URL(f.action, window.location.origin).pathname === pathCari);

        const q = new URLSearchParams({ tanggal_check_in: masuk, tanggal_check_out: keluar });
        const jumlahTamu = formCari?.elements.jumlah_tamu?.value;
        const jumlahKamar = formCari?.elements.jumlah_kamar?.value;
        if (jumlahTamu) q.set('jumlah_tamu', jumlahTamu);
        if (jumlahKamar) q.set('jumlah_kamar', jumlahKamar);
        if (pilihTipe?.value) q.set('tipe_kamar_id', pilihTipe.value);

        grid.classList.add('menuju-halaman');
        info?.classList.add('mencari');

        const pergi = () => { window.location.href = `${urlCari}?${q}#hasil`; };
        if (kurangiGerak || segera) pergi(); else setTimeout(pergi, 850);
    }

    // Tombol "kembali" peramban bisa memulihkan halaman dari cache: bersihkan status.
    window.addEventListener('pageshow', () => {
        berpindah = false;
        grid.classList.remove('menuju-halaman');
        info?.classList.remove('mencari');
    });

    grid.addEventListener('mouseleave', () => tandai());

    function tampilInfo(h) {
        if (!info) return;
        info.replaceChildren();
        info.hidden = false;
        info.classList.remove('is-error');
        const tanggal = dariIso(h.tanggal);
        const kiri = element('div');
        kiri.append(element('strong', formatTanggal.format(tanggal)));

        let teks;
        if (h.status === 'tidak_dapat_dipesan') {
            teks = h.total > 0 ? 'Tanggal ini tidak dapat dipesan (sudah lewat atau di luar jangka waktu pemesanan).' : 'Belum ada kamar yang dapat dipesan.';
        } else if (h.status === 'penuh') {
            teks = `Semua ${h.total} kamar terisi pada malam ini. Coba tanggal lain atau tipe kamar lain.`;
        } else {
            teks = `${h.sisa} dari ${h.total} kamar tersedia untuk menginap malam ini (${labelKalender[h.status].toLowerCase()}).`;
        }
        kiri.append(element('p', teks, 'muted'));
        info.append(kiri);
    }

    const pindahBulan = () => { if (masuk) tampilPilihan(); else if (info) info.hidden = true; muat(); };
    prev.addEventListener('click', () => { bulan--; if (bulan < 0) { bulan = 11; tahun--; } pindahBulan(); });
    next.addEventListener('click', () => { bulan++; if (bulan > 11) { bulan = 0; tahun++; } pindahBulan(); });
    pilihTipe?.addEventListener('change', () => { masuk = null; keluar = null; cache.clear(); if (info) info.hidden = true; muat(); });

    muat();
});

// Form reservasi: harga, sisa kamar, dan peringatan ikut berubah saat pilihan diubah.
document.querySelectorAll('[data-ringkasan]').forEach((form) => {
    const halaman = form.closest('.checkout-page') ?? document;
    const pesan = halaman.querySelector('[data-pesan]');
    const kirim = form.querySelectorAll('[data-submit]');
    const masukInput = form.elements.tanggal_check_in;
    const keluarInput = form.elements.tanggal_check_out;
    let versi = 0;
    let tunda;

    const isi = (kunci, nilai) => {
        halaman.querySelectorAll(`[data-out="${kunci}"]`).forEach((node) => {
            if (node.textContent === nilai) return;
            node.textContent = nilai;
            node.classList.remove('berubah');
            void node.offsetWidth;
            node.classList.add('berubah');
        });
    };

    const tampilPesan = (teks) => {
        if (pesan) {
            pesan.hidden = !teks;
            pesan.textContent = teks || '';
        }
        kirim.forEach((tombol) => { tombol.disabled = Boolean(teks); });
    };

    function rapikanTanggal() {
        const awal = masukInput.value;
        if (!awal) return;
        const minimum = tambahHari(awal, 1);
        keluarInput.min = minimum;
        if (!keluarInput.value || keluarInput.value < minimum) keluarInput.value = minimum;
    }

    async function hitung() {
        const saya = ++versi;
        rapikanTanggal();

        const q = new URLSearchParams({
            tipe_kamar_id: form.elements.tipe_kamar_id.value,
            tanggal_check_in: masukInput.value,
            tanggal_check_out: keluarInput.value,
            jumlah_tamu: form.elements.jumlah_tamu.value || '1',
            jumlah_kamar: form.elements.jumlah_kamar.value || '1',
            sarapan: form.elements.sarapan.value,
            merokok: form.elements.merokok.value,
        });

        try {
            const respons = await fetch(`${form.dataset.endpoint}?${q}`, { headers: { Accept: 'application/json' } });
            const hasil = await respons.json().catch(() => ({}));
            if (saya !== versi) return;

            if (!respons.ok) {
                tampilPesan(Object.values(hasil.errors ?? {}).flat().join(' ') || 'Periksa kembali tanggal dan jumlah pemesanan.');
                return;
            }

            isi('malam', `${hasil.malam} malam`);
            isi('kamar', `${hasil.jumlah_kamar} kamar`);
            isi('kamar-angka', String(hasil.jumlah_kamar));
            isi('label-sarapan', hasil.sarapan ? 'Termasuk' : 'Tidak');
            isi('label-merokok', hasil.merokok ? 'Smoking' : 'Non-smoking');
            isi('biaya-kamar', rupiah.format(Number(hasil.biaya.kamar)));
            isi('biaya-sarapan', rupiah.format(Number(hasil.biaya.sarapan)));
            isi('total', rupiah.format(Number(hasil.biaya.total)));

            const sisa = { 0: hasil.sisa_non, 1: hasil.sisa_smoking };
            form.querySelectorAll('[data-sisa]').forEach((node) => {
                node.textContent = `${sisa[node.dataset.sisa]} kamar tersisa`;
            });

            tampilPesan(hasil.pesan);
        } catch (e) {
            if (saya === versi) tampilPesan('Gagal menghitung harga. Periksa koneksi Anda lalu coba lagi.');
        }
    }

    const jadwalkan = () => { clearTimeout(tunda); tunda = setTimeout(hitung, 250); };

    form.addEventListener('change', jadwalkan);
    form.querySelectorAll('input[type="number"]').forEach((input) => input.addEventListener('input', jadwalkan));
    rapikanTanggal();
});