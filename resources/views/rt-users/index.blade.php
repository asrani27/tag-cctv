@extends('layouts.admin')

@section('title', 'Pengguna RT')
@section('page_title', 'Pengguna RT')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Pengguna RT</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola akun RT di wilayah kelurahan Anda. Akun RT dapat menginput data usulan untuk wilayah yang sama.</p>
        </div>
        <div>
            @if (auth()->user()->hasDefaultPassword())
                <x-button variant="secondary" size="md" :href="route('profile.edit')" class="border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100" title="Ganti password terlebih dahulu untuk menambah pengguna RT">
                    Ganti Password untuk Menambah Pengguna RT
                </x-button>
            @else
                <x-button variant="primary" size="md" :href="route('rt-users.create')">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Pengguna RT
                </x-button>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('rt-users.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs space-y-3">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="md:col-span-3">
                <label for="search" class="block text-xs font-semibold text-slate-700 uppercase mb-1">Pencarian</label>
                <input type="text" id="search" name="search" value="{{ $search }}" placeholder="Cari nama atau email RT..." class="block w-full rounded-lg border border-slate-300 text-sm px-3.5 py-2 focus:border-emerald-500" />
            </div>
            <div class="flex items-end gap-2">
                <x-button type="submit" variant="primary" size="md" class="w-full sm:w-auto">Cari</x-button>
                @if ($search)
                    <a href="{{ route('rt-users.index') }}" class="px-3 py-2 text-xs font-medium text-slate-600 hover:text-slate-900 border border-slate-300 rounded-lg hover:bg-slate-50 transition">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <x-card padding="p-0">
        @if ($rtUsers->isEmpty())
            <div class="text-center py-12 px-4">
                <h3 class="text-sm font-semibold text-slate-800">Belum ada pengguna RT</h3>
                <p class="text-xs text-slate-500 mt-1 mb-4">Tambahkan akun RT agar dapat menginput data usulan untuk wilayah Anda.</p>
            </div>
        @else
            @include('rt-users._table')

            <div class="px-6 py-4 border-t border-slate-200">
                {{ $rtUsers->links() }}
            </div>
        @endif
    </x-card>
</div>
@endsection
