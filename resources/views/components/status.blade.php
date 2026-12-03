@props(['status'])
@php
    $kelas = $status === 'menunggu_konfirmasi' ? 'menunggu' : $status;
    $label = \App\Models\Reservasi::LABEL_STATUS[$status]
        ?? ucfirst(str_replace(['check_in', '_'], ['check-in', ' '], $status));
@endphp
<span {{ $attributes->class(['status', 'status-'.$kelas]) }}>{{ $label }}</span>