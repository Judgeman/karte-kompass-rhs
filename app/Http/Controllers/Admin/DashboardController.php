<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $categories = Category::query()
            ->with(['tasks' => fn ($query) => $query->withCount('solutions')])
            ->orderBy('position')->orderBy('name')
            ->get();

        return view('admin.dashboard', [
            'categories' => $categories,
            'pendingCount' => User::whereNull('approved_at')->count(),
        ]);
    }
}
