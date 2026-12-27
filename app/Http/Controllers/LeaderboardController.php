<?php

namespace App\Http\Controllers;

use App\Models\Leaderboard;
use App\Models\User;
use App\Support\Ascent;
use App\Support\Ranking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class LeaderboardController extends Controller
{
    /** Oft ohne Anmeldung erreichbar. Von allen anderen Benutzern darf hier nur die Anzahl nach außen. */
    public function __invoke(Leaderboard $leaderboard): Response|RedirectResponse
    {
        abort_unless($leaderboard->is_active, 404);
        if ($leaderboard->requires_login && auth()->guest()) {
            return redirect()->guest(route('login'))->with('status', 'Melde dich an, dann siehst du die Bestenliste.');
        }

        $everyone = User::whereNotNull('approved_at')->withSum('solutions', 'points')->orderBy('name')->get();

        return response()->view('leaderboard', [
            'title' => $leaderboard->title,
            // Nur die Anzahl der Abzeichen: Welche es gibt, bleibt eine Überraschung
            'ranking' => Ranking::of($everyone->whereIn('id', $leaderboard->users()->pluck('users.id')))
                ->map(fn (array $row) => [...$row, 'badges' => count((new Ascent($row['points']))->reached())]),
            'overall' => $leaderboard->shows_overall ? Ranking::of($everyone)->pluck('rank', 'user.id') : null,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
