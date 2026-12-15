@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-5">
    <x-card>
        <h2 class="text-2xl font-bold text-gray-900">Selamat Datang, {{ $user->name }}!</h2>
        <p class="text-gray-500 mb-4">Ringkasan pelaporan keluhan dan progres tindak lanjut</p>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            @if($user->hasPermission('manage_complaint_reports'))
                <a href="{{ route('complaint-reports.create') }}" class="flex items-center p-3 bg-sp-primary/5 hover:bg-sp-primary/10 rounded-lg transition-colors group">
                    <div class="w-9 h-9 bg-sp-primary rounded-lg flex items-center justify-center mr-3 text-white flex-shrink-0 shadow-sm"><i class="bi bi-plus-circle-fill"></i></div>
                    <div>
                        <div class="font-semibold text-sp-navy">Buat Pelaporan</div>
                        <div class="text-xs text-sp-primary">Laporkan keluhan baru</div>
                    </div>
                </a>
            @endif

            @if($user->hasPermission('manage_complaint_reports'))
                <a href="{{ route('complaint-reports.index') }}" class="flex items-center p-3 bg-blue-500/5 hover:bg-blue-500/10 rounded-lg transition-colors group">
                    <div class="w-9 h-9 bg-blue-500 rounded-lg flex items-center justify-center mr-3 text-white flex-shrink-0 shadow-sm"><i class="bi bi-person-lines-fill"></i></div>
                    <div>
                        <div class="font-semibold text-sp-navy">Pelaporan Saya</div>
                        <div class="text-xs text-blue-500">Keluhan & status persetujuan</div>
                    </div>
                </a>
            @endif

            @if($user->hasPermission('view_all_complaint_reports'))
                <a href="{{ route('report-complaints.index') }}" class="flex items-center p-3 bg-emerald-500/5 hover:bg-emerald-500/10 rounded-lg transition-colors group">
                    <div class="w-9 h-9 bg-emerald-500 rounded-lg flex items-center justify-center mr-3 text-white flex-shrink-0 shadow-sm"><i class="bi bi-people-fill"></i></div>
                    <div>
                        <div class="font-semibold text-sp-navy">Report Pelaporan</div>
                        <div class="text-xs text-emerald-600">Seluruh keluhan & persetujuan</div>
                    </div>
                </a>
            @endif
        </div>
    </x-card>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        @foreach($stats as $stat)
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4">
                <div class="flex items-start justify-between">
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide">{{ $stat['label'] }}</div>
                        <div class="text-2xl font-bold text-sp-navy mt-1">{{ number_format($stat['value'], 0, ',', '.') }}</div>
                        <div class="text-[11px] text-gray-400 mt-0.5">{{ $stat['hint'] }}</div>
                    </div>
                    <div class="w-9 h-9 {{ $stat['color'] }} rounded-lg flex items-center justify-center text-white flex-shrink-0">
                        <i class="bi {{ $stat['icon'] }}"></i>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-sp-navy">Timeline Pelaporan &amp; Tindak Lanjut</h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Gantt Chart jadwal pelaporan, tahapan tindak lanjut, dan target Go Live tahun {{ $selectedYear }}.
                    @if($selectedUnitLabel) Unit {{ $selectedUnitLabel }}. @endif
                    @if($overdueCount > 0)
                        <span class="text-red-600 font-semibold">{{ $overdueCount }} approval melewati target Go Live.</span>
                    @endif
                </p>
            </div>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="gantt_zoom" value="{{ $ganttZoom }}">
                <input type="hidden" name="gantt_date" value="{{ $ganttPeriod['anchor']->toDateString() }}">
                <label for="dashboard-search" class="text-xs font-semibold text-gray-600">Cari</label>
                <div class="relative">
                    <i class="bi bi-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-gray-400"></i>
                    <input id="dashboard-search" type="search" name="q" value="{{ $search }}"
                           placeholder="Keluhan, unit, pembuat…"
                           class="w-52 pl-7 pr-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                </div>
                <button type="submit"
                        class="inline-flex h-[34px] w-9 items-center justify-center text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"
                        title="Cari">
                    <i class="bi bi-search text-[12px]"></i>
                </button>
                @if($search)
                    <a href="{{ route('dashboard', array_filter(['year' => $selectedYear, 'unit_id' => $selectedUnitId, 'gantt_zoom' => $ganttZoom, 'gantt_date' => $ganttPeriod['anchor']->toDateString()])) }}"
                       class="text-xs font-semibold text-gray-500 hover:text-sp-primary"
                       title="Hapus pencarian">
                        Reset
                    </a>
                @endif
                <label for="dashboard-unit" class="text-xs font-semibold text-gray-600">Unit</label>
                <select id="dashboard-unit" name="unit_id" onchange="this.form.submit()"
                        class="px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white max-w-[220px] focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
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

        <x-card :padding="false">
            <x-gantt-chart
                :period="$ganttPeriod"
                :rows="$ganttRows"
                :navigation="$ganttNavigation"
                :zoom="$ganttZoom"
            />
        </x-card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-5">
        <x-card title="Approval per Tahap" subtitle="Berdasarkan tahap timeline saat ini">
            @if($stageRows->isEmpty())
                <div class="py-8 text-center text-sm text-gray-500">Belum ada data approval.</div>
            @else
                <div class="space-y-2.5">
                    @php $maxStage = $stageRows->max('total') ?: 1; @endphp
                    @foreach($stageRows as $row)
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-gray-700 truncate" title="{{ $row['stage'] }}">{{ $row['stage'] }}</span>
                                <span class="font-bold text-sp-navy ml-2">{{ $row['total'] }}</span>
                            </div>
                            <div class="mt-1 h-2 rounded-full bg-gray-100 overflow-hidden">
                                <div class="h-full bg-sp-primary" style="width: {{ (int) round($row['total'] / $maxStage * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        <x-card title="Approval Aktif" subtitle="Diurutkan berdasarkan target Go Live terdekat">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="px-3 py-2">Keluhan</th>
                            <th class="px-3 py-2">Tahap</th>
                            <th class="px-3 py-2">Target</th>
                            <th class="px-3 py-2 text-right">Sisa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($activeApprovals as $approval)
                            @php
                                $stage = $approval->currentStage();
                                $days = $approval->daysToGoLive();
                            @endphp
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-3 py-2">
                                    <a href="{{ route('approvals.show', $approval) }}" class="font-semibold text-sp-primary hover:underline line-clamp-1">{{ $approval->title }}</a>
                                    <div class="text-[11px] text-gray-400">{{ $approval->unit_name ?: '—' }}</div>
                                </td>
                                <td class="px-3 py-2 text-xs">
                                    <div>{{ $stage?->stage_name ?? '—' }}</div>
                                    <div class="text-[11px] text-gray-400">{{ $approval->statusLabel() }}</div>
                                </td>
                                <td class="px-3 py-2 text-xs whitespace-nowrap">{{ $approval->target_go_live?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-3 py-2 text-right text-xs whitespace-nowrap">
                                    @if($days === null)
                                        <span class="text-gray-400">—</span>
                                    @elseif($days < 0)
                                        <span class="font-semibold text-red-600">Lewat {{ abs($days) }}h</span>
                                    @else
                                        <span class="text-gray-600">{{ $days }}h</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-6 text-center text-gray-500">Belum ada approval aktif.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Timeline Terdekat" subtitle="Tahap yang belum selesai">
            <div class="space-y-2.5">
                @forelse($upcomingTimelines as $timeline)
                    <div class="border border-gray-100 rounded-lg p-3 hover:bg-gray-50">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-gray-800 truncate">{{ $timeline->stage_name }}</div>
                                <div class="text-xs text-gray-500 mt-0.5 truncate">{{ $timeline->approval?->title }}</div>
                            </div>
                            <span class="text-[11px] font-semibold whitespace-nowrap {{ $timeline->isOverdue() ? 'text-red-600' : 'text-gray-500' }}">
                                {{ $timeline->plannedPeriodLabel() }}
                            </span>
                        </div>
                        <div class="mt-1 flex items-center gap-2 text-[11px]">
                            <span class="inline-flex px-2 py-0.5 rounded-full font-semibold {{ $timeline->status === 'blocked' ? 'bg-red-100 text-red-800' : ($timeline->status === 'in_progress' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-700') }}">
                                {{ $timeline->statusLabel() }}
                            </span>
                            <span class="text-gray-400">{{ $timeline->approval?->unit_name ?: '—' }}</span>
                            @if($timeline->note_type === 'alert')
                                <span class="inline-flex items-center gap-0.5 text-amber-600 font-semibold"><i class="bi bi-exclamation-triangle"></i> Alert</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-sm text-gray-500 py-6 text-center">Tidak ada timeline mendatang.</div>
                @endforelse
            </div>
        </x-card>
    </div>
</div>
@endsection
