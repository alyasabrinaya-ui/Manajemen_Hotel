<div class="table-scroll">
    <table>
        <thead>
            <tr>
                <th>Kode reservasi</th><th>Tamu</th><th>Tanggal bayar</th><th>Nominal</th><th>Status reservasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pembayaran as $item)
                <tr>
                    <td>{{ $item->reservasi->kode_reservasi }}</td>
                    <td>{{ $item->reservasi->tamu->nama ?? '-' }}</td>
                    <td>{{ $item->tanggal_bayar->format('d/m/Y H:i') }}</td>
                    <td>Rp {{ number_format((float) $item->nominal, 2, ',', '.') }}</td>
                    <td><x-status :status="$item->reservasi->statusTampil()" /></td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada pembayaran valid pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>