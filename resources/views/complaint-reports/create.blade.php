@extends('layouts.app')

@section('title', 'Buat Pelaporan')

@section('content')
<div class="max-w-full mx-auto">
    <x-card>
        <x-slot name="title">Buat Pelaporan Keluhan</x-slot>
        <x-slot name="subtitle">Pilih unit dan kategori, lalu jelaskan keluhan Anda. Pelaporan akan berstatus Baru / Diajukan dan ditindaklanjuti oleh admin.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('complaint-reports.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        @if($unitsError)
            <div class="mb-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                <i class="bi bi-exclamation-triangle"></i> Gagal memuat unit dari db_user: {{ $unitsError }}
            </div>
        @endif

        @php
            $unitOptions = collect($units)->map(fn ($unit) => [
                'value' => $unit->id,
                'label' => $unit->nama_unit.($unit->kode_unit ? ' ('.$unit->kode_unit.')' : ''),
                'search' => $unit->nama_unit,
            ]);
            $categoryOptions = $categories->map(fn ($category) => [
                'value' => $category->id,
                'label' => $category->name,
            ]);
        @endphp

        <form action="{{ route('complaint-reports.store') }}" method="POST" enctype="multipart/form-data" autocomplete="off">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-searchable-select
                    name="unit_id"
                    label="Unit"
                    :options="$unitOptions"
                    :selected="old('unit_id', $defaultUnitId)"
                    placeholder="-- Pilih unit --"
                    :required="true"
                    class="md:col-span-2"
                />

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Kategori Keluhan <span class="text-red-500">*</span></label>
                    <x-searchable-select
                        name="category_id"
                        :options="$categoryOptions"
                        :selected="old('category_id')"
                        placeholder="-- Pilih kategori --"
                        :required="true"
                        class="mb-0"
                    />
                    @error('category_id')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Keluhan <span class="text-red-500">*</span></label>
                    <textarea name="keluhan" rows="4" required maxlength="5000"
                              class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary"
                              placeholder="Jelaskan keluhan...">{{ old('keluhan') }}</textarea>
                    @error('keluhan')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    <p class="mt-1 text-xs text-gray-500">Satu pelaporan berisi satu keluhan. Untuk keluhan lain, buat pelaporan baru.</p>
                </div>

                <div class="md:col-span-2">
                    <label for="harapan_solusi" class="block text-xs font-semibold text-gray-700 mb-1">Harapan / Solusi <span class="text-gray-400 font-normal">(opsional)</span></label>
                    <textarea id="harapan_solusi" name="harapan_solusi" rows="3" maxlength="5000"
                              class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary"
                              placeholder="Tuliskan harapan atau solusi yang diinginkan...">{{ old('harapan_solusi') }}</textarea>
                    @error('harapan_solusi')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>
            </div>

            @if($categories->isEmpty())
                <p class="mt-2 text-xs text-amber-600">Belum ada kategori aktif. Tambah di menu <a href="{{ route('complaint-categories.index') }}" class="underline">Kategori Keluhan</a>.</p>
            @endif

            <div class="mt-4 mb-3">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Lampiran (bisa lebih dari satu)</label>
                <input type="file" name="attachments[]" multiple
                       accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                       class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white file:mr-3 file:rounded file:border-0 file:bg-sp-primary/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-sp-primary">
                <p class="mt-1 text-xs text-gray-500">Format: jpg, jpeg, png, pdf. Maks 5MB per file.</p>
                @error('attachments.*')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-gray-100">
                <a href="{{ route('complaint-reports.index') }}" class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
                <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-send"></i> Kirim Pelaporan</button>
            </div>
        </form>
    </x-card>
</div>
@endsection
