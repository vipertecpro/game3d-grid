<?php

namespace Vipertecpro\Game3dGrid;

use Closure;

/** New pieces in the empty cells. */
final class Refill
{
    /**
     * @param  Closure(Cell): mixed  $pick  what goes in a cell (a seeded random kind, say)
     * @return list<Spawn>
     */
    public static function fill(Board $board, Closure $pick): array
    {
        $spawns = [];
        for ($r = 0; $r < $board->rows; $r++) {
            for ($c = 0; $c < $board->cols; $c++) {
                $cell = new Cell($c, $r);
                if ($board->get($cell) === null) {
                    $value = $pick($cell);
                    $board->set($cell, $value);
                    $spawns[] = new Spawn($cell, $value);
                }
            }
        }

        return $spawns;
    }
}
