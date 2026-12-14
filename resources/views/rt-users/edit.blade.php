@extends('layouts.admin')

@section('title', 'Edit Pengguna RT: ' . $rtUser->name)
@section('page_title', 'Edit Pengguna RT')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Edit Pengguna RT: {{ $rtUser->name }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">Perbarui profil, password, atau status akun RT</p>
        </div>
        <x-button variant="outline" size="sm" :href="route('rt-users.index')">Kembali</x-button>
    </div>

    @include('rt-users._form', [
        'action' => route('rt-users.update', $rtUser),
        'method' => 'PUT',
        'rtUser' => $rtUser,
        'submitLabel' => 'Simpan Perubahan',
    ])
</div>
@endsection
