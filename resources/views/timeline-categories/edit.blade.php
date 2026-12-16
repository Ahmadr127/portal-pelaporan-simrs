@extends('layouts.app')

@section('title', 'Edit Kategori Timeline')

@section('content')
<div class="max-w-full mx-auto">
    <x-card>
        <x-slot name="title">Edit Kategori Timeline</x-slot>
        <x-slot name="actions">
            <a href="{{ route('timeline-categories.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        <form action="{{ route('timeline-categories.update', $timelineCategory) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-input name="name" label="Nama Kategori" :value="$timelineCategory->name" :required="true" />
                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Status</label>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 mt-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $timelineCategory->is_active)) class="rounded border-gray-300 text-sp-primary focus:ring-sp-primary/30">
                        Aktif (bisa dipilih saat membuat timeline)
                    </label>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-gray-100">
                <a href="{{ route('timeline-categories.index') }}" class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
                <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-check-lg"></i> Simpan</button>
            </div>
        </form>
    </x-card>
</div>
@endsection
