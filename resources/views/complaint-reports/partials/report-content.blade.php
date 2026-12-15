@php
    $itemCount = $complaintReport->items->count();
@endphp

<div class="space-y-3">
    <div class="text-sm font-semibold text-sp-navy">Daftar Keluhan ({{ $itemCount ?: 1 }})</div>
    @forelse($complaintReport->items as $idx => $item)
        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
            <div class="flex items-center justify-between gap-2 mb-1">
                <div class="text-xs font-semibold text-gray-500">Keluhan #{{ $idx + 1 }}</div>
                <span class="inline-flex px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold">{{ $item->kategori_keluhan ?: ($item->category->name ?? '-') }}</span>
            </div>
            <div class="text-sm text-gray-800 whitespace-pre-line">{{ $item->keluhan }}</div>
        </div>
    @empty
        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
            <div class="flex items-center justify-between gap-2 mb-1">
                <div class="text-xs font-semibold text-gray-500">Keluhan</div>
                <span class="inline-flex px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold">{{ $complaintReport->kategori_keluhan ?: ($complaintReport->category->name ?? '-') }}</span>
            </div>
            <div class="text-sm text-gray-800 whitespace-pre-line">{{ $complaintReport->keluhan }}</div>
        </div>
    @endforelse
</div>

<div class="mt-5">
    <div class="text-sm font-semibold text-sp-navy mb-2">Lampiran ({{ $complaintReport->attachments->count() }})</div>
    @if($complaintReport->attachments->isEmpty())
        <div class="text-sm text-gray-500">Tidak ada lampiran.</div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
            @foreach($complaintReport->attachments as $att)
                <a href="{{ asset('storage/'.$att->file_path) }}" target="_blank" class="flex items-center gap-3 rounded-md border border-gray-200 px-3 py-2 hover:bg-gray-50">
                    <i class="bi bi-paperclip text-gray-400"></i>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-sp-primary truncate">{{ $att->file_name }}</div>
                        <div class="text-xs text-gray-400">{{ $att->mime_type ?: 'file' }} · {{ $att->file_size ? number_format($att->file_size/1024, 1).' KB' : '-' }}</div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
