<h3>Data tamu</h3>
<p class="hint">Isi email atau nomor HP (minimal salah satu, boleh keduanya).</p>
<div class="form-grid">
    <x-field name="nama" label="Nama tamu" maxlength="255" required />
    <x-field name="email" label="Email tamu (opsional jika nomor HP diisi)" type="email" maxlength="255" />
    <x-field name="no_hp" label="Nomor HP (opsional jika email diisi)" type="tel" maxlength="20" placeholder="08xxxxxxxxxx" />
    <x-field name="no_identitas" label="Nomor identitas (NIK 16 digit)" maxlength="16" inputmode="numeric" required />
    <x-field name="status_pernikahan" label="Status pernikahan" type="select" required>
        <option value="">Pilih status</option>
        @foreach (\App\Support\Kontak::STATUS_PERNIKAHAN as $nilai => $label)
            <option value="{{ $nilai }}">{{ $label }}</option>
        @endforeach
    </x-field>
</div>

<h3>Jadwal &amp; pilihan menginap</h3>
<div class="form-grid">
    <x-field name="tanggal_check_in" label="Check-in" type="date" :min="today()->toDateString()" :value="today()->toDateString()" required />
    <x-field name="tanggal_check_out" label="Check-out" type="date" :min="today()->addDay()->toDateString()" :value="today()->addDay()->toDateString()" required />
    <x-field name="jumlah_tamu" label="Jumlah tamu" type="number" value="1" min="1" max="1000" required />
    <x-field name="jumlah_kamar" label="Jumlah kamar" type="number" value="1" min="1" max="100" required />

    <x-field name="merokok" label="Preferensi kamar" type="select" required>
        <option value="0" selected>Non-smoking</option>
        <option value="1">Smoking</option>
    </x-field>
    <x-field name="sarapan" label="Sarapan (breakfast)" type="select" required>
        <option value="0" selected>Tanpa sarapan</option>
        <option value="1">Dengan sarapan (+Rp {{ number_format((float) \App\Models\Pengaturan::angka('sarapan_per_malam'), 0, ',', '.') }}/kamar/malam)</option>
    </x-field>

    <x-field name="tipe_kamar_id" label="Tipe kamar" type="select" required>
        <option value="">Pilih tipe kamar</option>
        @foreach ($tipeKamars as $tipe)
            <option value="{{ $tipe->id }}">{{ $tipe->nama_tipe }} · {{ $tipe->kapasitas }} tamu · Rp {{ number_format((float) $tipe->harga_per_malam, 0, ',', '.') }}/malam</option>
        @endforeach
    </x-field>
</div>
<p class="muted" data-info-ketersediaan>Tipe kamar yang penuh pada tanggal dan pilihan di atas otomatis tidak bisa dipilih.</p>
<x-field name="permintaan_khusus" label="Permintaan khusus" type="textarea" rows="2" maxlength="2000" />
<p class="muted">Pembayaran (bayar di tempat atau transfer) dipilih resepsionis pada halaman detail setelah reservasi tersimpan.</p>

<script>
    (() => {
        const form = document.currentScript.closest('form');
        if (!form) return;

        const isi = (nama) => form.elements[nama];
        const tipe = isi('tipe_kamar_id');
        const url = @json(route('katalog.sisa-tipe'));
        const labelAsli = new Map(
            [...tipe.options].filter((o) => o.value).map((o) => [o.value, o.textContent])
        );
        let versi = 0;

        async function perbarui() {
            const masuk = isi('tanggal_check_in').value;
            const keluar = isi('tanggal_check_out').value;
            if (!masuk || !keluar || keluar <= masuk) return;

            const saya = ++versi;
            const query = new URLSearchParams({
                tanggal_check_in: masuk,
                tanggal_check_out: keluar,
                merokok: isi('merokok').value,
            });

            try {
                const respons = await fetch(`${url}?${query}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!respons.ok || saya !== versi) return;

                const sisa = await respons.json();
                const butuh = parseInt(isi('jumlah_kamar').value || '1', 10);

                [...tipe.options].forEach((opsi) => {
                    if (!opsi.value) return;
                    const jumlah = Number(sisa[opsi.value] ?? 0);
                    const penuh = jumlah < butuh;

                    opsi.disabled = penuh;
                    opsi.textContent = labelAsli.get(opsi.value)
                        + (penuh ? ' — PENUH' : ` — sisa ${jumlah} kamar`);
                });

                if (tipe.selectedOptions[0]?.disabled) tipe.value = '';
            } catch (e) {
                /* biarkan; validasi server tetap berjalan */
            }
        }

        ['tanggal_check_in', 'tanggal_check_out', 'merokok', 'jumlah_kamar']
            .forEach((nama) => isi(nama)?.addEventListener('change', perbarui));
        form.addEventListener('reset', () => setTimeout(perbarui, 0));

        perbarui();
    })();
</script>