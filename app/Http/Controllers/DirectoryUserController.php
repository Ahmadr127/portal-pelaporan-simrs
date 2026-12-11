<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\Auth\DbUserAuthenticator;
use App\Services\Integration\DbUserService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class DirectoryUserController extends Controller
{
    public function __construct(
        private readonly DbUserService $dbUsers,
        private readonly DbUserAuthenticator $authenticator,
    ) {}

    public function index(Request $request)
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'unit_id' => $request->input('unit_id'),
            'per_page' => (int) $request->input('per_page', 15),
            'page' => (int) $request->input('page', 1),
        ];

        $error = null;
        $users = new LengthAwarePaginator(collect(), 0, $filters['per_page'] ?: 15, 1);

        try {
            $users = $this->dbUsers->list($filters);
            $units = $this->dbUsers->units();
        } catch (Throwable $e) {
            $units = collect();
            $error = $e->getMessage();
        }

        return view('directory-users.index', [
            'users' => $users,
            'units' => $units,
            'error' => $error,
            'search' => $filters['search'],
            'unitId' => $filters['unit_id'],
        ]);
    }

    public function create()
    {
        $this->guardDbUser();

        return view('directory-users.create', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->guardDbUser();

        try {
            $id = $this->dbUsers->create($data);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (! empty($data['role_id'])) {
            try {
                $dbUser = $this->dbUsers->find($id);
                if ($dbUser) {
                    $this->authenticator->provision($dbUser, (int) $data['role_id']);
                }
            } catch (Throwable $e) {
                session()->flash('warning', 'Data db_user tersimpan, tetapi profil akses lokal gagal dibuat: '.$e->getMessage());
            }
        }

        return redirect()->route('directory-users.show', $id)
            ->with('success', 'Pengguna berhasil ditambahkan ke db_user.');
    }

    public function show(int $directoryUser)
    {
        try {
            $user = $this->dbUsers->find($directoryUser);
        } catch (Throwable $e) {
            return redirect()->route('directory-users.index')->with('error', $e->getMessage());
        }

        abort_if(! $user, 404);

        $localUser = User::with('role')->where('db_user_id', $directoryUser)->first();

        return view('directory-users.show', [
            'user' => $user,
            'localUser' => $localUser,
        ]);
    }

    public function edit(int $directoryUser)
    {
        $this->guardDbUser();

        try {
            $user = $this->dbUsers->find($directoryUser);
        } catch (Throwable $e) {
            return redirect()->route('directory-users.index')->with('error', $e->getMessage());
        }

        abort_if(! $user, 404);

        return view('directory-users.edit', $this->formData($user));
    }

    public function update(Request $request, int $directoryUser)
    {
        $data = $this->validated($request, true);
        $this->guardDbUser();

        try {
            $this->dbUsers->update($directoryUser, $data);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->syncLocalProfile($directoryUser, $request, $data);

        return redirect()->route('directory-users.show', $directoryUser)
            ->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(int $directoryUser)
    {
        $this->guardDbUser();

        if ((int) auth()->user()?->db_user_id === $directoryUser) {
            return back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        try {
            $this->dbUsers->delete($directoryUser);
        } catch (ValidationException $e) {
            return back()->with('error', $e->validator->errors()->first());
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        try {
            User::where('db_user_id', $directoryUser)->first()?->delete();
        } catch (Throwable) {
            // Penghapusan db_user sudah berhasil; kegagalan lokal tidak fatal.
        }

        return redirect()->route('directory-users.index')
            ->with('success', 'Pengguna berhasil dihapus dari db_user.');
    }

    private function formData(?object $user = null): array
    {
        try {
            $units = $this->dbUsers->units();
            $error = null;
        } catch (Throwable $e) {
            $units = collect();
            $error = $e->getMessage();
        }

        $roles = Role::orderBy('display_name')->get();
        $currentRole = null;

        if ($user) {
            $local = User::where('db_user_id', $user->id)->first();
            $currentRole = $local?->role_id;
        }

        return [
            'user' => $user,
            'units' => $units,
            'roles' => $roles,
            'currentRole' => $currentRole,
            'error' => $error,
        ];
    }

    private function validated(Request $request, bool $isUpdate = false): array
    {
        return $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nip' => ['nullable', 'string', 'max:50'],
            'username' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'unit_id' => ['nullable', 'integer'],
            'role_id' => ['nullable', 'integer', Rule::exists('roles', 'id')],
            'password' => [$isUpdate ? 'nullable' : 'required', 'string', 'min:6', 'confirmed'],
        ]);
    }

    private function syncLocalProfile(int $directoryUserId, Request $request, array $data): void
    {
        $roleId = ! empty($data['role_id']) ? (int) $data['role_id'] : null;

        try {
            $directoryUser = $this->dbUsers->find($directoryUserId);
            if (! $directoryUser) {
                return;
            }

            $localUser = User::withTrashed()->where('db_user_id', $directoryUserId)->first();

            if (! $localUser && $roleId !== null) {
                $localUser = $this->authenticator->provision($directoryUser, $roleId);
            }

            if ($localUser) {
                $this->authenticator->syncProfileFromDirectory($localUser, $directoryUser);
                if ($roleId !== null) {
                    if (method_exists($localUser, 'trashed') && $localUser->trashed()) {
                        $localUser->restore();
                    }
                    $localUser->forceFill(['role_id' => $roleId])->save();
                }
            }
        } catch (Throwable $e) {
            session()->flash('warning', 'Data db_user tersimpan, tetapi profil akses lokal gagal disinkronkan: '.$e->getMessage());
        }
    }

    private function guardDbUser(): void
    {
        if (! $this->dbUsers->isAvailable()) {
            abort(503, 'Koneksi db_user tidak tersedia. Periksa konfigurasi DB_USER_* pada .env.');
        }
    }
}
