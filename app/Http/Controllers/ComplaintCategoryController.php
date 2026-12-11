<?php

namespace App\Http\Controllers;

use App\Models\ComplaintCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ComplaintCategoryController extends Controller
{
    public function index()
    {
        $categories = ComplaintCategory::withCount('reports')->orderBy('name')->paginate(15)->withQueryString();

        return view('complaint-categories.index', compact('categories'));
    }

    public function create()
    {
        return view('complaint-categories.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:complaint_categories,name'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        ComplaintCategory::create([
            'name' => trim($data['name']),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return redirect()->route('complaint-categories.index')->with('success', 'Kategori keluhan berhasil dibuat.');
    }

    public function edit(ComplaintCategory $complaintCategory)
    {
        return view('complaint-categories.edit', compact('complaintCategory'));
    }

    public function update(Request $request, ComplaintCategory $complaintCategory)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('complaint_categories', 'name')->ignore($complaintCategory->id)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $complaintCategory->update([
            'name' => trim($data['name']),
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        return redirect()->route('complaint-categories.index')->with('success', 'Kategori keluhan berhasil diperbarui.');
    }

    public function destroy(ComplaintCategory $complaintCategory)
    {
        if ($complaintCategory->reports()->exists()) {
            return back()->with('error', 'Kategori tidak bisa dihapus karena sudah dipakai laporan. Nonaktifkan saja.');
        }

        $complaintCategory->delete();

        return redirect()->route('complaint-categories.index')->with('success', 'Kategori keluhan berhasil dihapus.');
    }
}
