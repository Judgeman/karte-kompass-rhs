<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function create(): View
    {
        return view('admin.category-form', ['category' => new Category(['position' => 0])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Category::create($this->validated($request, new Category));

        return redirect()->route('admin.dashboard')->with('status', 'Kategorie angelegt.');
    }

    public function edit(Category $category): View
    {
        return view('admin.category-form', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return redirect()->route('admin.dashboard')->with('status', 'Kategorie gespeichert.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->tasks()->exists()) {
            return redirect()->route('admin.dashboard')
                ->with('error', "„{$category->name}“ enthält noch Aufgaben. Verschiebe oder lösche sie zuerst.");
        }

        $category->delete();

        return redirect()->route('admin.dashboard')->with('status', 'Kategorie gelöscht.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Category $category): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories')->ignore($category)],
            'description' => ['nullable', 'string', 'max:2000'],
            'picture' => ['required', Rule::in(array_keys(Category::PICTURES))],
            'position' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);
    }
}
