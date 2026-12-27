<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

final class Ranking
{
    /**
     * Sortiert nach Punkten. Gleich viele Punkte ergeben denselben Platz.
     *
     * @param  Collection<int, User>  $users  geladen mit withSum('solutions', 'points')
     * @return Collection<int, array{rank: int, user: User, points: int}>
     */
    public static function of(Collection $users): Collection
    {
        $rows = $users->map(fn (User $user) => ['user' => $user, 'points' => (int) $user->solutions_sum_points])->sortByDesc('points')->values();
        $first = $rows->unique('points')->map(fn (array $row, int $index) => ['points' => $row['points'], 'rank' => $index + 1])->pluck('rank', 'points');

        return $rows->map(fn (array $row) => ['rank' => $first[$row['points']], ...$row]);
    }
}
