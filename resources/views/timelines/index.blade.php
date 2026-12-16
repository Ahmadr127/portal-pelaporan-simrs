@extends('layouts.app')

@section('title', 'Timeline')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Timeline Sistem &amp; Fitur</x-slot>
        <x-slot name="subtitle">Kelola timeline mandiri per sistem/fitur beserta tahapan dan progresnya.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('timelines.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                <i class="bi bi-plus-lg"></i> Tambah Timeline
            </a>
        </x-slot>

        <form method="GET" class="px-4 py-3 border-b border-gray-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 items-end">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Cari</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama timeline / kategori / tahap / pembuat..."
                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Kategori</label>
                <select name="category_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center justify-end gap-2">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-search"></i> Filter</button>
                <a href="{{ route('timelines.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </div>
        </form>

        <x-table :columns="['Nama Sistem / Fitur', 'Kategori', 'Tahap & Progres', 'Pembuat', 'Aksi']" :pagination="$timelines" class="border-0 rounded-none shadow-none" empty="Belum ada timeline.">
            @foreach($timelines as $timeline)
                @php
                    $stage = $timeline->currentStage();
                    $progressStatus = $timeline->progressStatus();
                    $progressBadge = match ($progressStatus) {
                        'done' => 'bg-emerald-100 text-emerald-800',
                        'in_progress' => 'bg-blue-100 text-blue-800',
                        'blocked' => 'bg-red-100 text-red-800',
                        default => 'bg-gray-100 text-gray-700',
                    };
                @endphp
                <tr class="hover:bg-gray-50 align-top">
                    <td class="px-4 py-2.5 text-sm">
                        <a href="{{ route('timelines.show', $timeline) }}" class="font-semibold text-sp-navy hover:text-sp-primary hover:underline">{{ $timeline->name }}</a>
                        @if($timeline->description)
                            <div class="mt-0.5 max-w-md text-xs text-gray-500 line-clamp-2" title="{{ $timeline->description }}">{{ $timeline->description }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">
                        @if($timeline->category)
                            <span class="inline-flex px-2 py-0.5 rounded-full bg-sp-primary/10 text-sp-primary font-semibold">{{ $timeline->category->name }}</span>
                        @else
                            <span class="text-gray-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-xs whitespace-nowrap">
                        @if($stage)
                            <div class="font-semibold text-gray-800">{{ $stage->stage_name }}</div>
                            <div class="mt-0.5 flex items-center gap-1.5 text-gray-400">
                                <span class="inline-flex px-1.5 py-0.5 rounded-full text-[10px] font-semibold {{ $progressBadge }}">{{ $timeline->progressStatusLabel() }}</span>
                                <span>{{ $timeline->progressPercent() }}%</span>
                            </div>
                            <div class="mt-1 h-1.5 w-24 rounded-full bg-gray-200 overflow-hidden">
                                <div class="h-full bg-sp-primary" style="width: {{ $timeline->progressPercent() }}%"></div>
                            </div>
                        @else
                            <span class="text-gray-400">Belum ada tahap</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $timeline->creator->name ?? $timeline->creator->username ?? '—' }}</td>
                    <td class="px-4 py-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('timelines.show', $timeline) }}" class="text-sp-primary hover:underline text-xs font-semibold">Detail</a>
                            <a href="{{ route('timelines.edit', $timeline) }}" class="text-sp-primary hover:underline text-xs font-semibold">Edit</a>
                            <form action="{{ route('timelines.destroy', $timeline) }}" method="POST" onsubmit="return confirm('Hapus timeline ini beserta seluruh tahapannya?')">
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
