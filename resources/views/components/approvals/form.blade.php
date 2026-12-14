@props([
    'approval' => null,
    'action',
    'method' => 'POST',
    'units' => [],
    'unitsError' => null,
    'defaultUnitId' => null,
    'statuses' => [],
    'noteTypes' => [],
    'priorities' => [],
])

@php
    $unitOptions = collect($units)->map(fn ($unit) => [
        'value' => (string) $unit->id,
        'label' => $unit->nama_unit.($unit->kode_unit ? ' ('.$unit->kode_unit.')' : ''),
        'search' => $unit->nama_unit,
    ]);

    $existingTimelines = $approval
        ? $approval->timelines->map(fn ($t) => [
            'id' => $t->id,
            'stage_name' => $t->stage_name,
            'planned_date' => $t->planned_date?->toDateString(),
            'actual_date' => $t->actual_date?->toDateString(),
            'status' => $t->status,
            'note_type' => $t->note_type,
            'note' => $t->note,
        ])->values()->all()
        : [];

    if (empty($existingTimelines)) {
        $existingTimelines = [[
            'id' => null,
            'stage_name' => '',
            'planned_date' => '',
            'actual_date' => '',
            'status' => 'pending',
            'note_type' => 'fundamental',
            'note' => '',
        ]];
    }

    $oldTimelines = old('timelines', $existingTimelines);
@endphp

@if($unitsError)
    <div class="mb-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
        <i class="bi bi-exclamation-triangle"></i> Gagal memuat unit dari db_user: {{ $unitsError }}
    </div>
@endif

<form action="{{ $action }}" method="POST" autocomplete="off">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-gray-700 mb-1">Judul Pengajuan <span class="text-red-500">*</span></label>
            <input type="text" name="title" value="{{ old('title', $approval->title ?? '') }}" required maxlength="200"
                   placeholder="Contoh: Penambahan modul rekam medis elektronik"
                   class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
            @error('title')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>

        <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-gray-700 mb-1">Usulan <span class="text-red-500">*</span></label>
            <textarea name="proposal" rows="5" required maxlength="10000"
                      placeholder="Jelaskan usulan perubahan/kebutuhan beserta latar belakangnya..."
                      class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">{{ old('proposal', $approval->proposal ?? '') }}</textarea>
            @error('proposal')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>

        <x-searchable-select
            name="unit_id"
            label="Unit"
            :options="$unitOptions"
            :selected="old('unit_id', $approval->unit_id ?? $defaultUnitId)"
            placeholder="-- Pilih unit --"
            :required="true"
        />

        <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Prioritas</label>
            <select name="priority" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white">
                @foreach($priorities as $value => $label)
                    <option value="{{ $value }}" @selected(old('priority', $approval->priority ?? 'medium') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('priority')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Target Go Live</label>
            <input type="date" name="target_go_live"
                   value="{{ old('target_go_live', $approval?->target_go_live?->toDateString()) }}"
                   class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
            @error('target_go_live')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="mt-6" x-data="approvalTimeline(@js(array_values($oldTimelines)))">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <label class="block text-sm font-semibold text-sp-navy">Timeline Approval <span class="text-red-500">*</span></label>
                <p class="text-xs text-gray-500">Tahap terakhir wajib <strong>Go Live</strong>. Setiap tahap memiliki satu catatan fundamental/alert.</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="addStage()" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded-md hover:bg-sp-primary/5">
                    <i class="bi bi-plus-lg"></i> Tambah Tahap
                </button>
                <button type="button" @click="addGoLive()" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                    <i class="bi bi-flag"></i> Tambah Go Live
                </button>
            </div>
        </div>

        @error('timelines')<p class="mt-2 text-xs text-red-500">{{ $message }}</p>@enderror
        @error('timelines.*')<p class="mt-2 text-xs text-red-500">{{ $message }}</p>@enderror

        <div class="mt-3 space-y-3">
            <template x-for="(row, index) in rows" :key="row._key">
                <div class="rounded-lg border border-gray-200 bg-gray-50/60 p-3">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-sp-primary/10 text-xs font-bold text-sp-primary" x-text="index + 1"></span>
                            <span class="text-xs font-semibold text-gray-600">Tahap <span x-text="index + 1"></span></span>
                            <span x-show="isGoLive(row)" class="inline-flex px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-semibold">Go Live</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="moveUp(index)" x-show="index > 0" class="text-xs font-semibold text-gray-500 hover:underline">Naik</button>
                            <button type="button" @click="moveDown(index)" x-show="index < rows.length - 1" class="text-xs font-semibold text-gray-500 hover:underline">Turun</button>
                            <button type="button" @click="removeStage(index)" x-show="rows.length > 1" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                        </div>
                    </div>

                    <input type="hidden" :name="`timelines[${index}][id]`" :value="row.id ?? ''">

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="lg:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Tahap <span class="text-red-500">*</span></label>
                            <input type="text" :name="`timelines[${index}][stage_name]`" x-model="row.stage_name" required maxlength="120"
                                   placeholder="Contoh: Analisa Kebutuhan"
                                   class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Rencana Tanggal</label>
                            <input type="date" :name="`timelines[${index}][planned_date]`" x-model="row.planned_date"
                                   class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Realisasi Tanggal</label>
                            <input type="date" :name="`timelines[${index}][actual_date]`" x-model="row.actual_date"
                                   class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Status Tahap <span class="text-red-500">*</span></label>
                            <select :name="`timelines[${index}][status]`" x-model="row.status" required
                                    class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white">
                                @foreach($statuses as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Tipe Catatan <span class="text-red-500">*</span></label>
                            <select :name="`timelines[${index}][note_type]`" x-model="row.note_type" required
                                    class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white">
                                @foreach($noteTypes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2 lg:col-span-4">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Note Fundamental / Alert</label>
                            <textarea :name="`timelines[${index}][note]`" x-model="row.note" rows="2" maxlength="2000"
                                      :placeholder="row.note_type === 'alert' ? 'Tulis risiko/peringatan pada tahap ini...' : 'Tulis catatan fundamental pada tahap ini...'"
                                      class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary"></textarea>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <p class="mt-2 text-xs" :class="lastIsGoLive() ? 'text-emerald-600' : 'text-amber-600'">
            <i class="bi" :class="lastIsGoLive() ? 'bi-check-circle' : 'bi-exclamation-triangle'"></i>
            <span x-text="lastIsGoLive() ? 'Tahap terakhir sudah Go Live.' : 'Tahap terakhir belum Go Live. Tahap terakhir wajib Go Live.'"></span>
        </p>
    </div>

    <div class="flex justify-end gap-2 mt-5 pt-3 border-t border-gray-100">
        <a href="{{ $approval ? route('approvals.show', $approval) : route('approvals.index') }}"
           class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
        <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
            <i class="bi bi-check-lg"></i> {{ $approval ? 'Simpan Perubahan' : 'Simpan Pengajuan' }}
        </button>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('approvalTimeline', (initial = []) => ({
        rows: (initial.length ? initial : [{}]).map((row, index) => ({
            id: row.id ?? null,
            stage_name: row.stage_name ?? '',
            planned_date: row.planned_date ?? '',
            actual_date: row.actual_date ?? '',
            status: row.status ?? 'pending',
            note_type: row.note_type ?? 'fundamental',
            note: row.note ?? '',
            _key: 'row-' + index + '-' + Math.random().toString(16).slice(2),
        })),

        addStage() {
            this.rows.push(this.newRow(''));
        },

        addGoLive() {
            if (this.rows.some(row => this.isGoLive(row))) {
                return;
            }
            this.rows.push(this.newRow('Go Live'));
        },

        newRow(name) {
            return {
                id: null,
                stage_name: name,
                planned_date: '',
                actual_date: '',
                status: 'pending',
                note_type: 'fundamental',
                note: '',
                _key: 'row-' + Date.now() + '-' + Math.random().toString(16).slice(2),
            };
        },

        removeStage(index) {
            if (this.rows.length > 1) {
                this.rows.splice(index, 1);
            }
        },

        moveUp(index) {
            if (index > 0) {
                const [row] = this.rows.splice(index, 1);
                this.rows.splice(index - 1, 0, row);
            }
        },

        moveDown(index) {
            if (index < this.rows.length - 1) {
                const [row] = this.rows.splice(index, 1);
                this.rows.splice(index + 1, 0, row);
            }
        },

        isGoLive(row) {
            const name = (row.stage_name || '').toLowerCase().replace(/\s+/g, ' ');
            return name.includes('go live') || name.includes('golive');
        },

        lastIsGoLive() {
            return this.rows.length > 0 && this.isGoLive(this.rows[this.rows.length - 1]);
        },
    }));
});
</script>
@endpush
