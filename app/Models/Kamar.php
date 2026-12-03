<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kamar extends Model
{
    use HasFactory;

    protected $table = 'kamars';

    protected $fillable = [
        'tipe_kamar_id',
        'nomor_kamar',
        'lantai',
        'status',
        'boleh_merokok',
        'ada_view',
    ];

    public const STATUS = [
        'tersedia',
        'terisi',
        'dibersihkan',
        'perawatan',
    ];

    /**
     * Perubahan status manual yang boleh dilakukan resepsionis/admin.
     * Status "terisi" hanya diubah sistem lewat check-in/check-out.
     */
    public const TRANSISI = [
        'tersedia' => ['dibersihkan', 'perawatan'],
        'dibersihkan' => ['tersedia', 'perawatan'],
        'perawatan' => ['tersedia', 'dibersihkan'],
        'terisi' => [],
    ];

    public function bolehKe(string $status): bool
    {
        return $status === $this->status
            || in_array($status, self::TRANSISI[$this->status] ?? [], true);
    }

    protected static function booted(): void
    {
        static::saving(fn (Kamar $kamar) => $kamar->ada_view = true);
    }

    protected function casts(): array
    {
        return [
            'boleh_merokok' => 'boolean',
            'ada_view' => 'boolean',
        ];
    }

    public function scopeCocokUntuk(
        Builder $query,
        Reservasi $reservasi
    ): Builder {
        return $query
            ->where('tipe_kamar_id', $reservasi->tipe_kamar_id)
            ->where('boleh_merokok', $reservasi->merokok);
    }

    public function scopeBisaDitetapkan(
        Builder $query,
        Reservasi $reservasi
    ): Builder {
        return $query
            ->cocokUntuk($reservasi)
            ->whereNotIn('status', ['dibersihkan', 'perawatan'])
            ->whereDoesntHave(
                'reservasisBanyak',
                fn (Builder $q) => $q
                    ->bentrok(
                        $reservasi->tanggal_check_in->toDateString(),
                        $reservasi->tanggal_check_out->toDateString()
                    )
                    ->whereKeyNot($reservasi->id)
            );
    }

    /**
     * Apakah kamar ini sedang dipesan / dipakai reservasi yang masih aktif?
     * (menunggu pembayaran, dikonfirmasi, atau sedang check-in)
     */
    public function punyaPesananAktif(): bool
    {
        return $this->reservasisBanyak()
            ->where(function (Builder $q) {
                $q->where('reservasis.status', 'check_in')
                    ->orWhere(function (Builder $q) {
                        $q->memblokirKamar()
                            ->whereIn('reservasis.status', Reservasi::SEBELUM_CHECK_IN)
                            ->whereDate(
                                'reservasis.tanggal_check_out',
                                '>',
                                today()->toDateString()
                            );
                    });
            })
            ->exists();
    }

    /**
     * Samakan status kamar dengan pesanan yang ada:
     * dipesan / dikonfirmasi / dipakai => terisi, tidak ada pesanan => tersedia.
     * Kamar yang sedang dibersihkan atau perawatan tidak diubah.
     */
    public function sinkronStatus(): void
    {
        $kamar = static::find($this->id);

        if (! $kamar || in_array($kamar->status, ['dibersihkan', 'perawatan'], true)) {
            return;
        }

        $baru = $kamar->punyaPesananAktif() ? 'terisi' : 'tersedia';

        if ($baru !== $kamar->status) {
            $kamar->update(['status' => $baru]);
        }
    }

    public function tipeKamar(): BelongsTo
    {
        return $this->belongsTo(TipeKamar::class);
    }

    // Relasi lama tetap dipertahankan.
    public function reservasis(): HasMany
    {
        return $this->hasMany(Reservasi::class);
    }

    // Relasi baru untuk reservasi dengan banyak kamar.
    public function reservasisBanyak(): BelongsToMany
    {
        return $this->belongsToMany(
            Reservasi::class,
            'reservasi_kamar',
            'kamar_id',
            'reservasi_id'
        )->withTimestamps();
    }
}