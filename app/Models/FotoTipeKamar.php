<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class FotoTipeKamar extends Model
{
    protected $table = 'foto_tipe_kamars';

    protected $fillable = ['tipe_kamar_id', 'path', 'keterangan', 'urutan'];


public function url(): string
{
    if (
        str_starts_with($this->path, 'http://') ||
        str_starts_with($this->path, 'https://')
    ) {
        return $this->path;
    }

    if (str_starts_with($this->path, 'images/')) {
        return asset($this->path);
    }

    return Storage::disk(config('hotel.disk_foto'))->url($this->path);
}

    public function tipeKamar(): BelongsTo
    {
        return $this->belongsTo(TipeKamar::class);
    }
}