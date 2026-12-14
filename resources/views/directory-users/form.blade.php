@extends('layouts.app')

@section('title', $isEdit ? 'Edit Pengguna' : 'Tambah Pengguna')

@section('content')
<div class="max-w-full mx-auto">
    <x-card>
        <x-slot name="title">{{ $isEdit ? 'Edit Pengguna' : 'Tambah Pengguna' }}</x-slot>
        <x-slot name="subtitle">Data disimpan ke <code>db_user.users</code> (field lama sistem-user)</x-slot>
        <x-slot name="actions">
            <a href="{{ route('directory-users.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        @if($error)
            <div class="mb-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                <i class="bi bi-exclamation-triangle"></i> {{ $error }}
            </div>
        @endif

        <form action="{{ $isEdit ? route('directory-users.update', $user->id) : route('directory-users.store') }}" method="POST">
            @csrf
            @if($isEdit) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-input name="nama_lengkap" label="Nama Lengkap" :value="$user->nama_lengkap ?? null" :required="true" />
                <x-input name="nip" label="NIP" :value="$user->nip ?? null" />
                <x-input name="username" label="Username" :value="$user->username ?? null" :required="true" />
                <x-input name="email" label="Email" type="email" :value="$user->email ?? null" :required="true" />

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Unit Kerja</label>
                    <x-searchable-select name="unit_id" :options="collect($units)->map(fn($u) => ['value' => $u->id, 'label' => $u->nama_unit.' ('.$u->kode_unit.')', 'search' => $u->nama_unit])" :selected="old('unit_id', $user->unit_id ?? '')" placeholder="Tanpa unit" />
                    @error('unit_id')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Role (Akses Aplikasi)</label>
                    <x-searchable-select name="role_id" :options="collect($roles ?? [])->map(fn($r) => ['value' => $r->id, 'label' => $r->display_name.' ('.$r->name.')'])" :selected="old('role_id', $currentRole ?? '')" placeholder="Tanpa role" />
                    @error('role_id')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <x-input name="password" label="{{ $isEdit ? 'Password Baru (kosongkan bila tidak diubah)' : 'Password' }}"
                    type="password" :value="null" :required="! $isEdit"
                    help="Minimal 6 karakter" />

                <x-input name="password_confirmation" label="Konfirmasi Password" type="password" :value="null"
                    :required="! $isEdit" />
            </div>

            <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-gray-100">
                <a href="{{ route('directory-users.index') }}" class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
                <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-check-lg"></i> Simpan Pengguna</button>
            </div>
        </form>
    </x-card>
</div>
@endsection

