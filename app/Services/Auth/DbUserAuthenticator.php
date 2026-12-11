<?php

namespace App\Services\Auth;

use App\Models\Role;
use App\Models\User;
use App\Services\Integration\DbUserService;
use Illuminate\Support\Facades\Hash;
use Throwable;

/**
 * Autentikasi aplikasi memakai kredensial `db_user.users`.
 *
 * Tabel `users` lokal hanya menyimpan profil akses (role, status aktif,
 * penanda keamanan) yang ditautkan lewat `db_user_id`. Password tidak pernah
 * menjadi sumber kebenaran di aplikasi ini.
 */
class DbUserAuthenticator
{
    public function __construct(private readonly DbUserService $dbUsers) {}

    public function enabled(): bool
    {
        return (bool) config('services.db_user.auth', true);
    }

    /**
     * @return array{user: ?User, error: ?string}
     */
    public function attempt(string $login, string $password): array
    {
        if (! $this->dbUsers->isAvailable()) {
            return $this->fallbackAttempt($login, $password);
        }

        try {
            $directoryUser = $this->dbUsers->findForLogin($login);
        } catch (Throwable $e) {
            return ['user' => null, 'error' => 'Tidak dapat membaca db_user: '.$e->getMessage()];
        }

        if (! $directoryUser) {
            $local = $this->fallbackAttempt($login, $password);
            return $local['user'] ? $local : ['user' => null, 'error' => 'Username/email atau password salah.'];
        }

        if (! $this->dbUsers->verifyPassword($directoryUser, $password)) {
            $this->registerFailedAttempt($directoryUser);
            return ['user' => null, 'error' => 'Username/email atau password salah.'];
        }

        $user = $this->resolveProfile($directoryUser);

        if (! $user) {
            return [
                'user' => null,
                'error' => 'Akun Anda belum memiliki akses ke aplikasi ini. Hubungi Administrator.',
            ];
        }

        if (method_exists($user, 'trashed') && $user->trashed()) {
            return ['user' => null, 'error' => 'Akses akun ini sudah dicabut. Hubungi Administrator.'];
        }

        if (! $user->is_active) {
            return ['user' => null, 'error' => 'Akun Anda tidak aktif. Hubungi Administrator.'];
        }

        if (method_exists($user, 'isLocked') && $user->isLocked()) {
            return [
                'user' => null,
                'error' => 'Akun terkunci sementara sampai '.$user->locked_until->format('H:i').'. Coba lagi nanti.',
            ];
        }

        $this->syncProfileFromDirectory($user, $directoryUser);
        $this->ensureAdminRole($user, $directoryUser);

        $user->forceFill([
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();

        return ['user' => $user, 'error' => null];
    }

    public function resolveProfile(object $directoryUser): ?User
    {
        $user = User::withTrashed()->where('db_user_id', $directoryUser->id)->first();
        if ($user) {
            return $user;
        }

        $user = User::withTrashed()
            ->whereNull('db_user_id')
            ->where(function ($query) use ($directoryUser) {
                $query->where('username', $directoryUser->username);
                if (! empty($directoryUser->email)) {
                    $query->orWhere('email', $directoryUser->email);
                }
            })
            ->first();

        if ($user) {
            $user->forceFill(['db_user_id' => $directoryUser->id])->save();
            return $user;
        }

        if (! config('services.db_user.auto_provision', false)) {
            return null;
        }

        return $this->provision($directoryUser);
    }

    public function provision(object $directoryUser, ?int $roleId = null, bool $isActive = true): User
    {
        $roleName = $this->defaultRoleNameFor($directoryUser);
        $role = $roleId ? Role::find($roleId) : Role::where('name', $roleName)->first();
        if (! $role) {
            $role = Role::where('name', 'admin')->first();
        }
        if (! $role) {
            throw new \RuntimeException('Role default untuk akun db_user tidak ditemukan: '.$roleName);
        }

        $existing = User::withTrashed()
            ->where(function ($query) use ($directoryUser) {
                $query->where('db_user_id', $directoryUser->id)
                    ->orWhere('username', $directoryUser->username);
            })
            ->first();

        if ($existing) {
            $existing->forceFill([
                'db_user_id' => $directoryUser->id,
                'role_id' => $existing->role_id ?: $role->id,
            ])->save();
            return $existing;
        }

        return User::create([
            'db_user_id' => $directoryUser->id,
            'name' => $directoryUser->nama_lengkap ?? $directoryUser->username,
            'nik' => $directoryUser->nip ?? null,
            'username' => $directoryUser->username,
            'email' => $directoryUser->email ?? null,
            'password' => $directoryUser->password ?? Hash::make(str()->random(32)),
            'role_id' => $role->id,
            'is_active' => $isActive,
            'must_change_password' => false,
        ]);
    }

    private function defaultRoleNameFor(object $directoryUser): string
    {
        $username = strtolower(trim((string) ($directoryUser->username ?? '')));
        $adminUsernames = (array) config('services.db_user.admin_usernames', []);

        foreach ($adminUsernames as $candidate) {
            if ($username !== '' && $username === strtolower(trim((string) $candidate))) {
                return 'admin';
            }
        }

        return (string) config('services.db_user.default_role', 'user');
    }

    public function syncProfileFromDirectory(User $user, object $directoryUser): void
    {
        $attributes = [
            'name' => $directoryUser->nama_lengkap ?? $user->name,
            'nik' => $directoryUser->nip ?? null,
            'username' => $directoryUser->username ?? $user->username,
            'email' => $directoryUser->email ?? null,
        ];

        if (! empty($directoryUser->password)) {
            $attributes['password'] = $directoryUser->password;
        }

        $user->forceFill($attributes)->save();
    }

    private function ensureAdminRole(User $user, object $directoryUser): void
    {
        if ($this->defaultRoleNameFor($directoryUser) !== 'admin') {
            return;
        }

        $adminRole = Role::where('name', 'admin')->first();
        if (! $adminRole || (int) $user->role_id === (int) $adminRole->id) {
            return;
        }

        $user->forceFill(['role_id' => $adminRole->id])->save();
        $user->unsetRelation('role');
    }

    public function changePassword(User $user, string $newPassword): void
    {
        if (! $user->db_user_id) {
            throw new \RuntimeException('Akun ini tidak tertaut ke db_user sehingga password tidak dapat diubah.');
        }

        $this->dbUsers->changePassword($user->db_user_id, $newPassword);

        $user->forceFill([
            'password' => Hash::make($newPassword),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();
    }

    public function verifyCurrentPassword(User $user, string $password): bool
    {
        if ($user->db_user_id && $this->dbUsers->isAvailable()) {
            try {
                $directoryUser = $this->dbUsers->find($user->db_user_id);

                if ($directoryUser && isset($directoryUser->password)) {
                    return $this->dbUsers->verifyPassword($directoryUser, $password);
                }
            } catch (Throwable) {
                // Lanjut ke salinan hash lokal.
            }
        }

        return Hash::check($password, (string) $user->password);
    }

    /**
     * @return array{user: ?User, error: ?string}
     */
    private function fallbackAttempt(string $login, string $password): array
    {
        $user = User::withTrashed()->where('username', $login)->orWhere('email', $login)->first();

        if (! $user || ! Hash::check($password, (string) $user->password)) {
            if ($user && ! $user->trashed()) {
                $user->increment('failed_attempts');
                if ($user->failed_attempts >= 5) {
                    $user->forceFill(['locked_until' => now()->addMinutes(15), 'failed_attempts' => 0])->save();
                }
            }

            return ['user' => null, 'error' => 'Username/email atau password salah.'];
        }

        if ($user->trashed() || ! $user->is_active) {
            return ['user' => null, 'error' => 'Akun Anda tidak aktif. Hubungi Administrator.'];
        }

        if (method_exists($user, 'isLocked') && $user->isLocked()) {
            return [
                'user' => null,
                'error' => 'Akun terkunci sementara sampai '.$user->locked_until->format('H:i').'. Coba lagi nanti.',
            ];
        }

        $user->forceFill([
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();

        return ['user' => $user, 'error' => null];
    }

    private function registerFailedAttempt(object $directoryUser): void
    {
        $user = User::where('db_user_id', $directoryUser->id)->first();

        if (! $user) {
            return;
        }

        $user->increment('failed_attempts');

        if ($user->failed_attempts >= 5) {
            $user->forceFill(['locked_until' => now()->addMinutes(15), 'failed_attempts' => 0])->save();
        }
    }
}

