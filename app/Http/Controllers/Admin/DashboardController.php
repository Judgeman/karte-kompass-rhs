<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $categories = Category::query()
            ->with(['tasks' => fn ($query) => $query->withCount('solutions')])
            ->orderBy('position')->orderBy('name')
            ->get();

        return view('admin.dashboard', compact('categories'));
    }
}
