@php
    $selectedPermissions = old('permissions', $role?->permissions?->pluck('id')->all() ?? []);
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <x-input name="name" label="Nama Role" placeholder="Contoh: admin" :value="$role?->name" :required="true" />
    <x-input name="display_name" label="Display Name" placeholder="Contoh: Administrator" :value="$role?->display_name" :required="true" />
</div>

<div class="mb-3">
    <label for="description" class="block text-sm font-semibold text-sp-navy mb-1">Deskripsi</label>
    <textarea name="description" id="description" rows="3" placeholder="Deskripsi role"
              class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary transition-colors">{{ old('description', $role?->description) }}</textarea>
    @error('description')
        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
    @enderror
</div>

<div class="mb-4 max-w-xs">
    <label for="is_active" class="block text-sm font-semibold text-sp-navy mb-1">Status</label>
    <select name="is_active" id="is_active"
            class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md bg-white focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary transition-colors">
        <option value="1" @selected((string) old('is_active', $role?->is_active ?? true) === '1')>Aktif</option>
        <option value="0" @selected((string) old('is_active', $role?->is_active ?? true) === '0')>Tidak Aktif</option>
    </select>
    @error('is_active')
        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
    @enderror
</div>

<div class="mb-4">
    <label class="block text-sm font-semibold text-sp-navy">Permissions</label>
    <p class="text-xs text-gray-500 mb-2">Centang hak akses yang diberikan ke role ini.</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-2">
        @foreach($permissions as $permission)
            <label class="flex items-start gap-2 rounded-md border border-gray-200 bg-gray-50/50 px-3 py-2.5 cursor-pointer hover:border-sp-primary/40 hover:bg-sp-primary/5 transition-colors">
                <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                       @checked(in_array($permission->id, $selectedPermissions))
                       class="mt-0.5 rounded border-gray-300 text-sp-primary focus:ring-sp-primary">
                <span class="min-w-0">
                    <span class="block text-sm font-medium text-gray-800">{{ $permission->display_name }}</span>
                    <span class="block text-xs text-gray-500">{{ $permission->name }}</span>
                </span>
            </label>
        @endforeach
    </div>

    @error('permissions')
        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
    @enderror
    @error('permissions.*')
        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
    @enderror
</div>
