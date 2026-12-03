@extends('layouts.hotel')
@section('title', 'Akun staf')
@section('content')
<div class="spread section-heading"><h1>Akun staf</h1><a class="button" href="{{ route('admin.staf.create') }}">Tambah staf</a></div>
<p class="muted">Untuk akun staf yang sudah dibuat, admin hanya dapat mengubah peran. Email, nama, dan kata sandi hanya dapat diubah oleh pemilik akun melalui halaman Profil.</p>
<div class="panel table-scroll">
    <table>
        <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Tindakan</th></tr></thead>
        <tbody>@forelse ($staf as $akun)
            <tr>
                <td><strong>{{ $akun->name }}</strong></td>
                <td>{{ $akun->email }}</td>
                <td>{{ $akun->getRoleNames()->map(fn ($role) => ucfirst($role))->join(', ') }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.staf.peran', $akun) }}" class="inline-group">
                        @csrf @method('PATCH')
                        <label class="field">
                            <span class="sr-only">Peran untuk {{ $akun->name }}</span>
                            <select name="role" aria-label="Peran untuk {{ $akun->name }}">
                                @foreach (['admin', 'resepsionis'] as $role)
                                    <option value="{{ $role }}" @selected($akun->hasRole($role))>{{ ucfirst($role) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button class="button button-small">Simpan role</button>
                    </form>
                </td>
            </tr>
        @empty<tr><td colspan="4">Belum ada akun staf.</td></tr>
        @endforelse</tbody>
    </table>
    {{ $staf->links() }}
</div>
@endsection
