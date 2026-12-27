<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Leaderboard;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function index(): View
    {
        return view('admin.leaderboards', ['leaderboards' => Leaderboard::withCount('users')->orderBy('title')->get()]);
    }

    public function create(): View
    {
        return $this->form(new Leaderboard(['is_active' => true]));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Leaderboard);
    }

    public function edit(Leaderboard $leaderboard): View
    {
        return $this->form($leaderboard);
    }

    public function update(Request $request, Leaderboard $leaderboard): RedirectResponse
    {
        return $this->save($request, $leaderboard);
    }

    public function destroy(Leaderboard $leaderboard): RedirectResponse
    {
        $leaderboard->delete();

        return redirect()->route('admin.leaderboards.index')->with('status', "„{$leaderboard->title}“ ist gelöscht, der Link funktioniert nicht mehr.");
    }

    private function form(Leaderboard $leaderboard): View
    {
        return view('admin.leaderboard-form', [
            'leaderboard' => $leaderboard,
            'users' => User::whereNotNull('approved_at')->withSum('solutions', 'points')->orderBy('name')->get(),
            'chosen' => $leaderboard->users()->pluck('users.id')->all(),
        ]);
    }

    private function save(Request $request, Leaderboard $leaderboard): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'users' => ['required', 'array'],
            'users.*' => ['integer', 'distinct', Rule::exists('users', 'id')->whereNotNull('approved_at')],
        ], ['users.required' => 'Wähl mindestens eine Person aus.']);

        DB::transaction(function () use ($request, $leaderboard, $data) {
            $leaderboard->fill([
                'title' => $data['title'],
                'is_active' => $request->boolean('is_active'),
                'requires_login' => $request->boolean('requires_login'),
                'shows_overall' => $request->boolean('shows_overall'),
            ])->save();
            $leaderboard->users()->sync($data['users']);
        });

        return redirect()->route('admin.leaderboards.index')->with('status', "„{$leaderboard->title}“ ist gespeichert.");
    }
}
