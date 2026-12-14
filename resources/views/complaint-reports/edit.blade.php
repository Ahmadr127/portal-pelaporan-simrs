@extends('layouts.app')

@section('title', 'Edit Pelaporan')

@section('content')
<div class="max-w-full mx-auto">
    <x-card>
        <x-slot name="title">Edit Pelaporan Keluhan</x-slot>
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

        <form action="{{ route('complaint-reports.update', $complaintReport) }}" method="POST" enctype="multipart/form-data" autocomplete="off">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-searchable-select
                    name="unit_id"
                    label="Unit"
                    :options="$unitOptions"
                    :selected="old('unit_id', $complaintReport->unit_id ?: $defaultUnitId)"
                    placeholder="-- Pilih unit --"
                    :required="true"
                    class="md:col-span-2"
                />
            </div>

            @php
                $existingItems = $complaintReport->items->map(fn($i) => ['category_id' => $i->category_id, 'keluhan' => $i->keluhan])->values()->all();
                if (empty($existingItems)) {
                    $existingItems = [['category_id' => $complaintReport->category_id, 'keluhan' => $complaintReport->keluhan]];
                }
                $oldItems = old('items', $existingItems);
            @endphp
            <div x-data="{
                items: @js(array_values($oldItems)).map((item, index) => ({ ...item, _key: 'lama-' + index })),
                addItem() {
                    this.items.push({ category_id: '', keluhan: '', _key: 'baru-' + Date.now() + '-' + Math.random().toString(16).slice(2) });
                },
                removeItem(index) {
                    this.items.splice(index, 1);
                }
            }" class="space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <label class="block text-sm font-semibold text-sp-navy">Keluhan & Kategori <span class="text-red-500">*</span></label>
                        <p class="text-xs text-gray-500">Bisa tambah lebih dari satu keluhan.</p>
                    </div>
                    <button type="button" @click="addItem()" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded-md hover:bg-sp-primary/5">
                        <i class="bi bi-plus-lg"></i> Tambah Keluhan
                    </button>
                </div>
                @error('items')<p class="text-xs text-red-500">{{ $message }}</p>@enderror

                <template x-for="(item, index) in items" :key="item._key">
                    <div class="rounded-lg border border-gray-200 p-3 bg-gray-50/50">
                        <div class="flex items-center justify-between mb-2">
                            <div class="text-xs font-semibold text-gray-600">Keluhan #<span x-text="index + 1"></span></div>
                            <button type="button" x-show="items.length > 1" @click="removeItem(index)" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Kategori <span class="text-red-500">*</span></label>
                                <x-searchable-select
                                    name="items[{index}][category_id]"
                                    :options="$categoryOptions"
                                    model="item.category_id"
                                    placeholder="-- Pilih kategori --"
                                    required
                                    class="mb-0"
                                />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Keluhan <span class="text-red-500">*</span></label>
                                <textarea :name="`items[${index}][keluhan]`" x-model="item.keluhan" rows="3" required class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary" placeholder="Jelaskan keluhan..."></textarea>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            @if($complaintReport->attachments->isNotEmpty())
                <div class="mt-4 mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-2">Lampiran Saat Ini</label>
                    <div class="space-y-2">
                        @foreach($complaintReport->attachments as $att)
                            <label class="flex items-center justify-between gap-3 rounded-md border border-gray-200 px-3 py-2 text-sm">
                                <div class="min-w-0">
                                    <a href="{{ asset('storage/'.$att->file_path) }}" target="_blank" class="text-sp-primary hover:underline truncate block">{{ $att->file_name }}</a>
                                    <div class="text-xs text-gray-400">{{ $att->mime_type ?: 'file' }} · {{ $att->file_size ? number_format($att->file_size/1024, 1).' KB' : '-' }}</div>
                                </div>
                                <span class="flex items-center gap-2 flex-shrink-0 text-xs text-red-600">
                                    <input type="checkbox" name="remove_attachments[]" value="{{ $att->id }}" class="rounded border-gray-300 text-red-600 focus:ring-red-200">
                                    Hapus
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="mt-4 mb-3">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Tambah Lampiran Baru (bisa lebih dari satu)</label>
                <input type="file" name="attachments[]" multiple
                       accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                       class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white file:mr-3 file:rounded file:border-0 file:bg-sp-primary/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-sp-primary">
                <p class="mt-1 text-xs text-gray-500">Format: jpg, jpeg, png, pdf saja. Maks 5MB per file.</p>
                @error('attachments.*')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-gray-100">
                <a href="{{ route('complaint-reports.index') }}" class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
                <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-check-lg"></i> Simpan</button>
            </div>
        </form>
    </x-card>
</div>
@endsection
