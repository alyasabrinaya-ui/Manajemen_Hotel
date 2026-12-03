@props(['tipe'])

<article class="room-card">
    <a href="{{ route('katalog.show', $tipe) }}" class="room-image">
        <img
            src="{{ $tipe->fotoUrl() }}"
            alt="Interior kamar {{ $tipe->nama_tipe }}"
            width="800"
            height="533"
            loading="lazy"
        >
    </a>

    <div class="room-body">

        <div class="room-heading">
            <h3>{{ $tipe->nama_tipe }}</h3>

            <div class="room-meta">
                <span>{{ $tipe->kapasitas }} tamu</span>

                @if ($tipe->luas_m2)
                    <span>{{ $tipe->luas_m2 }} m²</span>
                @endif

                @if ($tipe->jenis_tempat_tidur)
                    <span>
                        {{ $tipe->jumlah_tempat_tidur }}
                        {{ $tipe->jenis_tempat_tidur }}
                    </span>
                @endif
            </div>
        </div>

        <p class="room-description">
            {{ \Illuminate\Support\Str::limit($tipe->deskripsi, 180) }}
        </p>

        <div class="room-booking-info">
            {{ $slot }}
        </div>

        <div class="card-bottom">
            <div class="room-price">
                <strong>
                    Rp {{ number_format((float) $tipe->harga_per_malam, 0, ',', '.') }}
                </strong>
                <span class="muted"> / malam</span>
            </div>

            <a
                class="text-link"
                href="{{ route('katalog.show', $tipe) }}"
            >
                Lihat detail <span aria-hidden="true">→</span>
            </a>
        </div>

    </div>
</article>
