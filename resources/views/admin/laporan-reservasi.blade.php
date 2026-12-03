<div class="table-scroll">
    <table>
        <thead>
            <tr>
                <th>Kode</th><th>Tamu</th><th>Check-in</th><th>Kamar</th><th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reservasi as $item)
                <tr>
                    <td>{{ $item->kode_reservasi }}</td>
                    <td>{{ $item->tamu->nama ?? '-' }}</td>
                    <td>{{ $item->tanggal_check_in->format('d/m/Y') }}</td>
                    <td>{{ $item->daftarKamar()->pluck('nomor_kamar')->implode(', ') ?: 'Belum ditetapkan' }}</td>
                    <td><x-status :status="$item->statusTampil()" /></td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada reservasi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>