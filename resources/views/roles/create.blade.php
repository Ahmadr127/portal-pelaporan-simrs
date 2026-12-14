@extends('layouts.app')

@section('title', 'Tambah Role')

@section('content')
<div class="max-w-4xl mx-auto">
    <x-card>
        <x-slot name="title">Tambah Role</x-slot>
        <x-slot name="subtitle">Isi data role, lalu centang permission yang diberikan.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('roles.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        <form action="{{ route('roles.store') }}" method="POST">
            @csrf

            @include('roles._fields', ['role' => null])

            <div class="flex items-center justify-end gap-2 border-t border-gray-100 pt-4">
                <a href="{{ route('roles.index') }}" class="inline-flex items-center px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                    <i class="bi bi-floppy"></i> Simpan Role
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
