@extends('layouts.app')

@section('title', 'Tambah Timeline')

@section('content')
<div class="max-w-full mx-auto">
    <x-card>
        <x-slot name="title">Tambah Timeline Sistem / Fitur</x-slot>
        <x-slot name="subtitle">Isi nama sistem/fitur, kategori, deskripsi, lalu susun tahapan timeline.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('timelines.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        @if($categories->isEmpty())
            <div class="mb-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                <i class="bi bi-exclamation-triangle"></i> Belum ada kategori timeline aktif. Tambah di menu
                <a href="{{ route('timeline-categories.index') }}" class="underline">Kategori Timeline</a>.
            </div>
        @endif

        <x-timelines.form
            :action="route('timelines.store')"
            method="POST"
            :categories="$categories"
            :note-types="$noteTypes"
        />
    </x-card>
</div>
@endsection
