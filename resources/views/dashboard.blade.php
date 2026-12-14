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

    <div class="space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-sp-navy">Jumlah Pelaporan per Unit</h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    @if($selectedUnitLabel)
                        Tren 12 bulan pelaporan unit {{ $selectedUnitLabel }} pada tahun {{ $selectedYear }}.
                    @else
                        Tren 12 bulan pelaporan setiap unit pada tahun {{ $selectedYear }}.
                    @endif
                </p>
            </div>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <label for="dashboard-unit" class="text-xs font-semibold text-gray-600">Unit</label>
                <select id="dashboard-unit" name="unit_id" onchange="this.form.submit()"
                        class="px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white max-w-[260px] focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                    <option value="">Semua Unit</option>
                    @if($selectedUnitId && !$units->contains(fn ($unit) => (int) $unit->id === $selectedUnitId))
                        <option value="{{ $selectedUnitId }}" selected>{{ $selectedUnitLabel ?? 'Unit #'.$selectedUnitId }}</option>
                    @endif
                    @foreach($units as $unit)
                        <option value="{{ $unit->id }}" @selected($selectedUnitId === (int) $unit->id)>
                            {{ $unit->nama_unit }}{{ $unit->kode_unit ? ' ('.$unit->kode_unit.')' : '' }}
                        </option>
                    @endforeach
                </select>
                <label for="dashboard-year" class="text-xs font-semibold text-gray-600">Tahun</label>
                <select id="dashboard-year" name="year" onchange="this.form.submit()"
                        class="px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                    @foreach($availableYears as $year)
                        <option value="{{ $year }}" @selected($year === $selectedYear)>{{ $year }}</option>
                    @endforeach
                </select>
                <noscript>
                    <button type="submit" class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Terapkan</button>
                </noscript>
            </form>
        </div>

        @if($unitTrends->isNotEmpty())
            <div class="grid grid-cols-1 lg:grid-cols-2 2xl:grid-cols-3 gap-4">
                @foreach($unitTrends as $trend)
                    <x-card>
                        <div class="flex items-start justify-between gap-3 mb-2">
                            <div class="min-w-0">
                                <h5 class="font-bold text-sp-navy truncate" title="{{ $trend['unit'] }}">{{ $trend['unit'] }}</h5>
                                <p class="text-[11px] text-gray-500 mt-0.5">Tren bulanan {{ $selectedYear }}</p>
                            </div>
                            <span class="inline-flex items-center gap-1 rounded-full bg-sp-primary/10 px-2.5 py-1 text-[11px] font-semibold text-sp-primary whitespace-nowrap">
                                <i class="bi bi-clipboard2-pulse"></i> {{ number_format($trend['total'], 0, ',', '.') }} laporan
                            </span>
                        </div>
                        <x-chart
                            type="line"
                            :labels="$monthLabels"
                            :datasets="[[
                                'label' => 'Jumlah Pelaporan',
                                'data' => $trend['data'],
                                'borderColor' => '#007774',
                                'backgroundColor' => 'rgba(0, 119, 116, 0.08)',
                                'pointBackgroundColor' => '#ffffff',
                                'pointBorderColor' => '#007774',
                                'pointBorderWidth' => 2,
                                'pointRadius' => 4,
                                'pointHoverRadius' => 6,
                                'pointHitRadius' => 12,
                                'borderWidth' => 2.5,
                                'tension' => 0.35,
                                'fill' => true,
                            ]]"
                            :options="[
                                'interaction' => ['mode' => 'index', 'intersect' => false],
                                'plugins' => [
                                    'legend' => ['display' => false],
                                    'tooltip' => ['displayColors' => false],
                                ],
                                'scales' => [
                                    'x' => [
                                        'grid' => ['display' => false],
                                        'ticks' => [
                                            'autoSkip' => true,
                                            'autoSkipPadding' => 6,
                                            'maxRotation' => 45,
                                            'minRotation' => 45,
                                            'font' => ['size' => 9],
                                        ],
                                    ],
                                    'y' => [
                                        'beginAtZero' => true,
                                        'suggestedMax' => 1,
                                        'ticks' => [
                                            'precision' => 0,
                                            'font' => ['size' => 9],
                                        ],
                                        'grid' => [
                                            'color' => 'rgba(148, 163, 184, 0.18)',
                                        ],
                                        'border' => ['display' => false],
                                    ],
                                ],
                            ]"
                            :height="220"
                        />
                    </x-card>
                @endforeach
            </div>
        @else
            <x-card>
                <div class="py-10 text-center">
                    <i class="bi bi-graph-up text-3xl text-gray-300"></i>
                    <p class="mt-2 text-sm text-gray-500">
                        Belum ada data pelaporan @if($selectedUnitLabel) untuk {{ $selectedUnitLabel }} @endif pada tahun {{ $selectedYear }}.
                    </p>
                </div>
            </x-card>
        @endif
    </div>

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
