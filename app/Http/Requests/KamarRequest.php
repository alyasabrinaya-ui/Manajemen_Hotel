<?php

namespace App\Http\Requests;

use App\Models\Kamar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KamarRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Preferensi merokok tetap dapat dipilih; pemandangan selalu tersedia.
        $this->merge([
            'boleh_merokok' => $this->boolean('boleh_merokok'),
            'ada_view' => true,
        ]);
    }

    public function rules(): array
    {
        return [
            'nomor_kamar' => ['required', 'string', 'max:30', Rule::unique('kamars')->ignore($this->route('kamar'))],
            'tipe_kamar_id' => ['required', 'integer', 'exists:tipe_kamars,id'],
            'lantai' => ['required', 'integer', 'min:0', 'max:1000'],
            'status' => ['required', Rule::in(array_diff(Kamar::STATUS, ['terisi']))],
            'boleh_merokok' => ['boolean'],
            'ada_view' => ['boolean'],
        ];
    }
}