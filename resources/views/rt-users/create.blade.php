@extends('layouts.admin')

@section('title', 'Tambah Pengguna RT')
@section('page_title', 'Tambah Pengguna RT')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Tambah Pengguna RT</h1>
            <p class="text-xs text-slate-500 mt-0.5">Buat akun RT untuk wilayah kelurahan Anda</p>
        </div>
        <x-button variant="outline" size="sm" :href="route('rt-users.index')">
            Kembali
        </x-button>
    </div>

    @include('rt-users._form', [
        'action' => route('rt-users.store'),
        'method' => 'POST',
        'rtUser' => null,
        'submitLabel' => 'Simpan Pengguna RT',
    ])
</div>
@endsection
