@extends('layouts.app')

@section('title', 'Atur Akses Pengguna')

@section('content')
<div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
    <div class="p-6 bg-white border-b border-gray-200">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Atur Akses Pengguna</h2>
                <p class="text-sm text-gray-500 mt-1">Identitas pengguna dikelola di db_user. Halaman ini hanya mengatur role dan status aktif lokal.</p>
            </div>
            <a href="{{ route('users.index') }}" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                Kembali
            </a>
        </div>

        <div class="mb-6 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div><div class="text-gray-500">Nama</div><div class="font-semibold">{{ $user->name }}</div></div>
            <div><div class="text-gray-500">NIP/NIK</div><div>{{ $user->nik ?? '—' }}</div></div>
            <div><div class="text-gray-500">Username</div><div class="font-mono">{{ $user->username }}</div></div>
            <div><div class="text-gray-500">Email</div><div>{{ $user->email ?? '—' }}</div></div>
            <div><div class="text-gray-500">ID db_user</div><div class="font-mono">{{ $user->db_user_id ?? '— (belum tertaut)' }}</div></div>
        </div>

        <form action="{{ route('users.update', $user) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2">
                    <label for="role_id" class="block text-sm font-medium text-gray-700">Role</label>
                    <select name="role_id" id="role_id" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm">
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" @selected(old('role_id', $user->role_id) == $role->id)>{{ $role->display_name }} ({{ $role->name }})</option>
                        @endforeach
                    </select>
                    @error('role_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-gray-300 text-green-600 focus:ring-green-500">
                        Akun aktif
                    </label>
                    <p class="mt-1 text-xs text-gray-500">Jika nonaktif, pengguna tidak bisa login ke aplikasi ini.</p>
                </div>

                <div class="md:col-span-2 flex justify-end">
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                        Simpan Akses
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
