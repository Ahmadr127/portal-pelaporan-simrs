@php
    $latestHistory = $report->latestStatusHistory;
    $latestNote = $latestHistory?->note;
@endphp

<td class="px-4 py-2.5 text-xs whitespace-nowrap">
    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $report->statusColor() }}">{{ $report->statusLabel() }}</span>
    @if($latestHistory)
        <div class="mt-1 text-[11px] text-gray-400">{{ $latestHistory->created_at?->format('d/m/Y H:i') }}</div>
    @endif
</td>

<td class="px-4 py-2.5 text-xs text-gray-600">
    @if($latestNote)
        <div class="max-w-xs whitespace-pre-line line-clamp-2" title="{{ $latestNote }}">{{ $latestNote }}</div>
    @else
        <span class="text-gray-400">—</span>
    @endif
</td>
