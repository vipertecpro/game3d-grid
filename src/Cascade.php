<?php

namespace Vipertecpro\Game3dGrid;

use Closure;

/** Clear the runs, let pieces fall, refill, and again, until the board is still. */
final class Cascade
{
    /**
     * At most `$limit` rounds: a `$pick` that keeps making runs cannot loop for ever.
     *
     * @param  Closure(Cell): mixed  $pick
     * @return list<Step>
     */
    public static function resolve(Board $board, Closure $pick, int $min = 3, int $limit = 20): array
    {
        $steps = [];
        for ($round = 0; $round < $limit; $round++) {
            $runs = Matches::find($board, $min);
            if ($runs === []) {
                break;
            }
            foreach (Matches::cells($runs) as $cell) {
                $board->set($cell, null);
            }
            $moves = Gravity::collapse($board);
            $spawns = Refill::fill($board, $pick);
            $steps[] = new Step($runs, $moves, $spawns);
        }

        return $steps;
    }
}
