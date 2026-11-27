<?php

namespace Vipertecpro\Game3dGrid;

use Closure;
use SplPriorityQueue;

/** The cheapest way across a grid (A*), round blocked cells. */
final class Pathfinder
{
    /**
     * `$cost` is what stepping onto a cell costs (1 by default; null: it is
     * blocked); `$blocked` lists cells no path enters. Diagonal steps on a
     * square grid only with `$diagonal`. Null when there is no way.
     *
     * @param  Closure(Cell): (float|int|null)|null  $cost
     * @param  list<Cell>  $blocked
     * @return list<Cell>|null  from `$from` to `$to`, both included
     */
    public static function find(Grid $grid, Cell $from, Cell $to, ?Closure $cost = null, array $blocked = [], bool $diagonal = false): ?array
    {
        if (! $grid->inBounds($from) || ! $grid->inBounds($to)) {
            return null;
        }
        $walls = [];
        foreach ($blocked as $b) {
            $walls[$b->key()] = true;
        }
        if (isset($walls[$to->key()])) {
            return null;
        }
        $open = new SplPriorityQueue;
        $open->setExtractFlags(SplPriorityQueue::EXTR_DATA);
        $serial = PHP_INT_MAX;
        $open->insert($from, [0.0, $serial--]);
        $came = [];
        $spent = [$from->key() => 0.0];
        $done = [];
        while (! $open->isEmpty()) {
            /** @var Cell $at */
            $at = $open->extract();
            if (isset($done[$at->key()])) {
                continue;
            }
            if ($at->equals($to)) {
                $path = [$at];
                while (isset($came[$at->key()])) {
                    $at = $came[$at->key()];
                    array_unshift($path, $at);
                }

                return $path;
            }
            $done[$at->key()] = true;
            foreach ($grid->neighbours($at, $diagonal) as $next) {
                if (isset($walls[$next->key()]) || isset($done[$next->key()])) {
                    continue;
                }
                $step = $cost === null ? 1.0 : $cost($next);
                if ($step === null) {
                    continue;
                }
                $total = $spent[$at->key()] + max(0.0, (float) $step);
                if ($total < ($spent[$next->key()] ?? INF)) {
                    $spent[$next->key()] = $total;
                    $came[$next->key()] = $at;
                    // A min-queue: the cost so far plus the steps still to go, a guess
                    // that never overshoots at 1 a step (with costs of its own, none: Dijkstra).
                    $guess = $cost === null ? $grid->distance($next, $to, $diagonal) : 0;
                    $open->insert($next, [-($total + $guess), $serial--]);
                }
            }
        }

        return null;
    }
}
