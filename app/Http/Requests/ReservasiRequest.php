<?php

namespace App\Http\Requests;

use App\Models\Reservasi;
use App\Support\Kontak;
use Illuminate\Foundation\Http\FormRequest;

class ReservasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('POST')
            ? $this->user()->can('create', Reservasi::class)
            : $this->user()->can('update', $this->route('reservasi'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(Kontak::bersihkan($this->only(['email', 'no_hp'])));
    }

    public static function tanggal(): array
    {
        return [
            'tanggal_check_in' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
            ],
            'tanggal_check_out' => [
                'required',
                'date_format:Y-m-d',
                'after:tanggal_check_in',
            ],
            'jumlah_tamu' => [
                'required',
                'integer',
                'min:1',
                'max:1000',
            ],
          'jumlah_kamar' => ['nullable', 'integer', 'min:1', 'max:100',
            'required',
            'integer',
            'min:1',
            'max:100',
        ],
        ];
    }

    public static function pilihan(): array
    {
        return [
            'sarapan' => ['nullable', 'boolean'],
            'merokok' => ['nullable', 'boolean'],
        ];
    }

    public function rules(): array
    {
        return [
            ...self::tanggal(),
            ...self::pilihan(),

            'tipe_kamar_id' => [
                $this->isMethod('POST') ? 'required' : 'nullable',
                'integer',
                'exists:tipe_kamars,id',
            ],

            'permintaan_khusus' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'nama' => [
                $this->isMethod('POST') ? 'required' : 'sometimes',
                'string',
                'max:255',
            ],

            'no_identitas' => [
                $this->isMethod('POST') ? 'required' : 'sometimes',
                'digits:16',
            ],

            ...$this->aturanKontak(),

            'status_pernikahan' => Kontak::aturanStatusPernikahan($this->isMethod('POST')),
        ];
    }

    /**
     * Email atau nomor HP: cukup salah satu, keduanya boleh. Saat memperbarui
     * (PUT/PATCH) data tamu tidak dikirim ulang sehingga hanya divalidasi bila ada.
     */
    private function aturanKontak(): array
    {
        return Kontak::aturan($this->isMethod('POST') ? 'wajib' : 'sometimes');
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama tamu wajib diisi.',
            'no_identitas.required' => 'Nomor identitas wajib diisi.',
            'no_identitas.digits' => 'Nomor identitas harus terdiri dari 16 angka.',
            ...Kontak::pesan(),
        ];
    }
}