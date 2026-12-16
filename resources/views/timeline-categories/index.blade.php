@extends('layouts.app')

@section('title', 'Kategori Timeline')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Kategori Timeline</x-slot>
        <x-slot name="subtitle">Kategori dinamis untuk timeline sistem/fitur.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('timeline-categories.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                <i class="bi bi-plus-lg"></i> Tambah Kategori
            </a>
        </x-slot>

        <x-table :columns="['Nama Kategori', 'Status', 'Jumlah Timeline', 'Aksi']" :pagination="$categories" class="border-0 rounded-none shadow-none" empty="Belum ada kategori timeline.">
            @foreach($categories as $category)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 font-semibold text-gray-800">{{ $category->name }}</td>
                    <td class="px-4 py-2.5">
                        @if($category->is_active)
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">Aktif</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-200 text-gray-700">Nonaktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-sm">{{ $category->timelines_count }}</td>
                    <td class="px-4 py-2.5">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('timeline-categories.edit', $category) }}" class="text-sp-primary hover:underline text-xs font-semibold">Edit</a>
                            <form action="{{ route('timeline-categories.destroy', $category) }}" method="POST" onsubmit="return confirm('Hapus kategori timeline ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-red-600 hover:underline text-xs font-semibold">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
