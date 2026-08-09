<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        return view('categories.index', [
            'categories' => Category::with(['parent'])
                ->withCount('items')
                ->when($request->input('visibility', 'active') !== 'all', fn ($query) => $query->where('is_active', $request->input('visibility', 'active') !== 'inactive'))
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = $request->string('search');
                    $query->where(fn ($subQuery) => $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%"));
                })
                ->when($request->filled('parent_id'), fn ($query) => $query->where('parent_id', $request->integer('parent_id')))
                ->orderBy('is_active', 'desc')
                ->orderBy('code')
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString(),
            'parentCategories' => Category::where('is_active', true)->orderBy('code')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('categories.create', [
            'parents' => Category::where('is_active', true)->orderBy('code')->orderBy('name')->get(),
        ]);
    }

    public function reference(): StreamedResponse
    {
        AuditLog::record('category.reference_download', 'Referensi kategori aktif diunduh.');

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['category_code', 'category', 'level', 'usable_for_item_import', 'parent_code', 'parent', 'description']);

            Category::with('parent')->where('is_active', true)->orderBy('code')->each(function (Category $category) use ($handle) {
                fputcsv($handle, [
                    $category->code,
                    $category->name,
                    filled($category->code) ? substr_count($category->code, '.') + 1 : null,
                    filled($category->code) && substr_count($category->code, '.') === 4 ? 'ya' : 'tidak',
                    $category->parent?->code,
                    $category->parent?->name,
                    $category->description,
                ]);
            });

            fclose($handle);
        }, 'referensi-kategori-aktif.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request)
    {
        $category = Category::create($this->validatedData($request));
        AuditLog::record('category.create', 'Kategori ditambahkan: '.$category->name, $category);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category)
    {
        return view('categories.edit', [
            'category' => $category,
            'parents' => Category::where('is_active', true)
                ->whereKeyNot($category->id)
                ->orderBy('code')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->validatedData($request, $category));
        AuditLog::record('category.update', 'Kategori diperbarui: '.$category->name, $category);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        $category->update(['is_active' => false]);
        AuditLog::record('category.deactivate', 'Kategori dinonaktifkan: '.$category->name, $category);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dinonaktifkan.');
    }

    private function validatedData(Request $request, ?Category $category = null): array
    {
        $categoryId = $category?->id;

        $data = $request->validate([
            'parent_id' => ['nullable', 'exists:categories,id,is_active,1'],
            'segment_code' => ['required', 'string', 'max:10', 'regex:/^[0-9]+$/'],
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($categoryId)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($category && (int) ($data['parent_id'] ?? 0) === $category->id) {
            throw ValidationException::withMessages([
                'parent_id' => 'Kategori tidak bisa menjadi induk untuk dirinya sendiri.',
            ]);
        }

        $parent = filled($data['parent_id'] ?? null)
            ? Category::find($data['parent_id'])
            : null;
        $data['code'] = $parent
            ? $parent->code.'.'.$data['segment_code']
            : $data['segment_code'];

        if (Category::where('code', $data['code'])->when($categoryId, fn ($query) => $query->whereKeyNot($categoryId))->exists()) {
            throw ValidationException::withMessages([
                'segment_code' => 'Kode level ini sudah digunakan pada induk yang dipilih.',
            ]);
        }

        unset($data['segment_code']);

        return $data;
    }
}
