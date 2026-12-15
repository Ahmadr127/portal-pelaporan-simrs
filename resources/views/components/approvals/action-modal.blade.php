@props([
    'approval',
    'allowedActions' => [],
])

@php
    $user = auth()->user();

    // Ubah status (CRUD status) khusus admin pemegang permission decide_approvals.
    // Pemilik keluhan tidak memiliki aksi status apa pun di halaman detail.
    $canDecide = $user->canDecideApprovals();
@endphp

@if($canDecide)
<div x-data="{ actionModal: false }" @keydown.escape.window="actionModal = false">
    <button type="button" @click="actionModal = true"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-sp-primary border border-sp-primary/30 rounded-md bg-white hover:bg-sp-primary/5">
        <i class="bi bi-lightning-charge"></i> Aksi Tersedia
    </button>

    <div x-show="actionModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-gray-900/50" @click="actionModal = false"></div>

        <div class="relative mx-auto my-8 w-full max-w-lg px-4">
            <div class="bg-white rounded-lg border border-gray-200 shadow-xl overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100">
                    <div>
                        <h5 class="font-bold text-sp-navy">Aksi Tersedia</h5>
                        <p class="text-xs text-gray-500 mt-0.5">Status saat ini: {{ $approval->statusLabel() }}</p>
                    </div>
                    <button type="button" @click="actionModal = false"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-md text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                            title="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('approvals.status', $approval) }}" class="p-4 space-y-4">
                    @csrf

                    <div class="rounded-lg border border-gray-200 p-3 space-y-3">
                        <div class="text-xs font-semibold uppercase text-gray-400">Ubah Status</div>

                        <div>
                            <label for="approval-status-{{ $approval->id }}" class="block text-[11px] font-semibold text-gray-500 mb-1">Status</label>
                            <select id="approval-status-{{ $approval->id }}" name="status"
                                    class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                                @foreach(\App\Models\Approval::STATUS_LABELS as $value => $label)
                                    <option value="{{ $value }}" @selected($approval->status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="approval-note-{{ $approval->id }}" class="block text-[11px] font-semibold text-gray-500 mb-1">Catatan (opsional)</label>
                            <input id="approval-note-{{ $approval->id }}" type="text" name="note" maxlength="2000"
                                   placeholder="Catatan perubahan status..."
                                   class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                            @error('note')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <button type="button" @click="actionModal = false"
                                class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                            Batal
                        </button>
                        <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                            <i class="bi bi-check2-circle"></i> Simpan Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endif
