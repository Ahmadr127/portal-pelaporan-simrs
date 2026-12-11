@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-5">
    <x-card>
        <h2 class="text-2xl font-bold text-gray-900">Selamat Datang, {{ $user->name }}!</h2>
        <p class="text-gray-500 mb-4">Portal Pelaporan SIMRS</p>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            @if($user->hasPermission('manage_complaint_reports') || $user->hasPermission('view_dashboard'))
            <a href="{{ route('complaint-reports.create') }}" class="flex items-center p-3 bg-sp-primary/5 hover:bg-sp-primary/10 rounded-lg transition-colors group">
                <div class="w-9 h-9 bg-sp-primary rounded-lg flex items-center justify-center mr-3 text-white flex-shrink-0 shadow-sm"><i class="bi bi-plus-circle-fill"></i></div>
                <div>
                    <div class="font-semibold text-sp-navy">Buat Pelaporan</div>
                    <div class="text-xs text-sp-primary">Input keluhan baru</div>
                </div>
            </a>
            @endif

            <a href="{{ route('complaint-reports.index') }}" class="flex items-center p-3 bg-blue-500/5 hover:bg-blue-500/10 rounded-lg transition-colors group">
                <div class="w-9 h-9 bg-blue-500 rounded-lg flex items-center justify-center mr-3 text-white flex-shrink-0 shadow-sm"><i class="bi bi-clipboard2-pulse-fill"></i></div>
                <div>
                    <div class="font-semibold text-sp-navy">Data Pelaporan</div>
                    <div class="text-xs text-blue-500">Lihat semua pelaporan</div>
                </div>
            </a>

            @if($user->hasPermission('manage_users'))
            <a href="{{ route('directory-users.index') }}" class="flex items-center p-3 bg-emerald-500/5 hover:bg-emerald-500/10 rounded-lg transition-colors group">
                <div class="w-9 h-9 bg-emerald-500 rounded-lg flex items-center justify-center mr-3 text-white flex-shrink-0 shadow-sm"><i class="bi bi-people-fill"></i></div>
                <div>
                    <div class="font-semibold text-sp-navy">Pengguna db_user</div>
                    <div class="text-xs text-emerald-600">Kelola user sumber db_user</div>
                </div>
            </a>
            @endif
        </div>
    </x-card>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach($stats as $stat)
            <x-stats :label="$stat['label']" :value="$stat['value']" :icon="$stat['icon']" :color="$stat['color']" />
        @endforeach
    </div>

    <x-card title="Jumlah Pelaporan per Unit" subtitle="Top 10 unit berdasarkan jumlah pelaporan">
        @if(count($unitChartLabels) > 0)
            <x-chart
                type="bar"
                :labels="$unitChartLabels"
                :datasets="[[ 
                    'label' => 'Jumlah Pelaporan',
                    'data' => $unitChartData,
                    'backgroundColor' => 'rgba(0, 119, 116, 0.7)',
                    'borderColor' => '#007774',
                    'borderWidth' => 1,
                ]]"
                :height="280"
            />
        @else
            <div class="text-sm text-gray-500 py-6 text-center">Belum ada data pelaporan.</div>
        @endif
    </x-card>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
        <x-card title="Recent Pelaporan per Unit per Bulan" subtitle="3 bulan terakhir">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="px-3 py-2">Bulan</th>
                            <th class="px-3 py-2">Unit</th>
                            <th class="px-3 py-2 text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($recentPerUnitMonth as $row)
                            <tr class="hover:bg-gray-50">
                                <td class="px-3 py-2 whitespace-nowrap">{{ $row->bulan }}</td>
                                <td class="px-3 py-2">{{ $row->unit_name ?: 'Tanpa Unit' }}</td>
                                <td class="px-3 py-2 text-right font-semibold text-sp-navy">{{ $row->total }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-3 py-6 text-center text-gray-500">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Pelaporan Terbaru" subtitle="10 pelaporan terakhir">
            <div class="space-y-3">
                @forelse($recentReports as $report)
                    <div class="border border-gray-100 rounded-lg p-3 hover:bg-gray-50">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-gray-800 truncate">{{ $report->unit_name ?: 'Tanpa Unit' }}</div>
                                <div class="text-xs text-gray-500 mt-0.5">
                                    @php $first = $report->items->first(); $count = $report->items->count(); @endphp
                                    {{ $first?->kategori_keluhan ?: ($report->kategori_keluhan ?: ($report->category->name ?? '-')) }}
                                    @if($count > 1) · {{ $count }} keluhan @endif
                                    · {{ $report->created_at?->format('d/m/Y H:i') }}
                                </div>
                            </div>
                            <a href="{{ route('complaint-reports.show', $report) }}" class="text-xs font-semibold text-sp-primary hover:underline flex-shrink-0">Detail</a>
                        </div>
                        <p class="text-sm text-gray-700 mt-2 line-clamp-2">{{ $first?->keluhan ?: $report->keluhan }}</p>
                        <div class="text-[11px] text-gray-400 mt-2">Oleh: {{ $report->creator->name ?? $report->creator->username ?? '-' }}</div>
                    </div>
                @empty
                    <div class="text-sm text-gray-500 py-6 text-center">Belum ada pelaporan.</div>
                @endforelse
            </div>
        </x-card>
    </div>
</div>
@endsection
