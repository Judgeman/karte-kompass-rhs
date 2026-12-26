<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $categories = Category::query()
            ->whereHas('publishedTasks')
            ->with(['publishedTasks' => fn ($query) => $query->withExists([
                'solutions as solved' => fn ($query) => $query->whereBelongsTo($user),
            ])])
            ->orderBy('position')->orderBy('name')
            ->get();

        $locations = $categories->flatMap->publishedTasks
            ->whereNotNull('location')
            ->groupBy('location')
            ->sortKeys(SORT_NATURAL | SORT_FLAG_CASE);
        $location = $request->query('ort');
        $location = is_string($location) && $locations->has($location) ? $location : null;

        return view('categories.index', [
            'categories' => $categories,
            'points' => $user->totalPoints(),
            'locations' => $locations,
            'location' => $location,
            'next' => $categories->flatMap->publishedTasks
                ->when($location, fn ($tasks) => $tasks->where('location', $location))
                ->firstWhere('solved', false),
        ]);
    }

    public function show(Request $request, Category $category): View
    {
        $tasks = $category->publishedTasks()
            ->withExists(['solutions as solved' => fn ($query) => $query->whereBelongsTo($request->user())])
            ->get();

        return view('categories.show', compact('category', 'tasks'));
    }
}
