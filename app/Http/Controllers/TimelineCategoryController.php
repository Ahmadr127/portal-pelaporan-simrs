<?php

namespace App\Http\Controllers;

use App\Models\TimelineCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TimelineCategoryController extends Controller
{
    public function index()
    {
        $categories = TimelineCategory::withCount('timelines')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('timeline-categories.index', compact('categories'));
    }

    public function create()
    {
        return view('timeline-categories.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:timeline_categories,name'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah digunakan.',
        ]);

        TimelineCategory::create([
            'name' => trim($data['name']),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return redirect()
            ->route('timeline-categories.index')
            ->with('success', 'Kategori timeline berhasil dibuat.');
    }

    public function edit(TimelineCategory $timelineCategory)
    {
        return view('timeline-categories.edit', compact('timelineCategory'));
    }

    public function update(Request $request, TimelineCategory $timelineCategory)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('timeline_categories', 'name')->ignore($timelineCategory->id)],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah digunakan.',
        ]);

        $timelineCategory->update([
            'name' => trim($data['name']),
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        return redirect()
            ->route('timeline-categories.index')
            ->with('success', 'Kategori timeline berhasil diperbarui.');
    }

    public function destroy(TimelineCategory $timelineCategory)
    {
        if ($timelineCategory->timelines()->exists()) {
            return back()->with('error', 'Kategori tidak bisa dihapus karena sudah dipakai timeline. Nonaktifkan saja.');
        }

        $timelineCategory->delete();

        return redirect()
            ->route('timeline-categories.index')
            ->with('success', 'Kategori timeline berhasil dihapus.');
    }
}
