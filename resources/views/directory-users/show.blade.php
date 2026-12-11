@extends('layouts.app')

@section('title', 'Detail Pengguna')

@section('content')
<div class="max-w-full mx-auto space-y-4">
    <x-card>
        <x-slot name="title">{{ $user->nama_lengkap }}</x-slot>
        <x-slot name="subtitle">db_user.users · ID {{ $user->id }}</x-slot>
        <x-slot name="actions">
            <a href="{{ route('directory-users.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            @if(auth()->user()->hasPermission('manage_users'))
                <a href="{{ route('directory-users.edit', $user->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-pencil"></i> Edit
                </a>
            @endif
        </x-slot>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Nama Lengkap</div><div class="font-semibold">{{ $user->nama_lengkap }}</div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">NIP</div><div class="font-mono">{{ $user->nip ?: '—' }}</div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Username</div><div>{{ $user->username }}</div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Email</div><div>{{ $user->email }}</div></div>
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Unit Kerja</div>
                <div>{{ $user->nama_unit ?: '—' }} @if($user->kode_unit)<span class="text-xs text-gray-400">({{ $user->kode_unit }})</span>@endif</div>
            </div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Status Unit</div><div>{{ $user->status_unit ?: '—' }}</div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Role (Akses Aplikasi)</div><div>{{ $localUser?->role?->display_name ?: ($localUser?->role?->name ?? '— (belum ada profil lokal)') }}</div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Status Akses Lokal</div><div>{{ $localUser ? ($localUser->is_active ? 'Aktif' : 'Nonaktif') : '—' }}</div></div>
        </div>
    </x-card>
</div>
@endsection
