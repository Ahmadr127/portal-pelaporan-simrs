<?php

namespace App\Http\Controllers;

use App\Services\Integration\DbUserService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Throwable;

/**
 * Daftar unit organisasi dari db_user (read-only).
 *
 * Master unit ada di db_user.units; halaman ini tidak menulis apa pun.
 * Sumbernya Collection (bukan query builder), jadi paginasi dibuat manual
 * agar bisa memakai komponen `x-table` yang sama dengan halaman lain.
 */
class UnitDirectoryController extends Controller
{
    private const PER_PAGE_OPTIONS = [5, 10, 25, 50, 100];

    public function __construct(private readonly DbUserService $dbUsers) {}

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $perPage = $this->perPage($request);
        $page = max(1, (int) $request->query('page', 1));
        $error = null;

        try {
            $units = $this->dbUsers->units();
        } catch (Throwable $e) {
            $units = collect();
            $error = $e->getMessage();
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $units = $units->filter(function ($unit) use ($needle) {
                $haystack = mb_strtolower(trim(($unit->kode_unit ?? '').' '.($unit->nama_unit ?? '')));

                return str_contains($haystack, $needle);
            })->values();
        }

        $total = $units->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);

        $paginator = new LengthAwarePaginator(
            $units->forPage($page, $perPage)->values(),
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('units.index', [
            'units' => $paginator,
            'error' => $error,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    }

    public function show(Request $request, int $unit)
    {
        $search = trim((string) $request->query('search', ''));
        $perPage = $this->perPage($request);
        $error = null;

        try {
            $unitData = $this->dbUsers->findUnit($unit);
        } catch (Throwable $e) {
            return redirect()->route('units.index')->with('error', $e->getMessage());
        }

        abort_if(! $unitData, 404);

        try {
            $members = $this->dbUsers->list([
                'unit_id' => $unit,
                'search' => $search,
                'per_page' => $perPage,
                'page' => (int) $request->query('page', 1),
            ]);
        } catch (Throwable $e) {
            $members = new LengthAwarePaginator(collect(), 0, $perPage, 1, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);
            $error = $e->getMessage();
        }

        return view('units.show', [
            'unit' => $unitData,
            'members' => $members,
            'error' => $error,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    }

    private function perPage(Request $request): int
    {
        $requested = (int) $request->query('per_page', 10);

        return in_array($requested, self::PER_PAGE_OPTIONS, true) ? $requested : 10;
    }
}
