<?php

namespace Vipertecpro\Game3dGrid;

/** Pieces fall into the empty cells below them, toward the last row. */
final class Gravity
{
    /** @return list<Move> */
    public static function collapse(Board $board): array
    {
        $moves = [];
        for ($c = 0; $c < $board->cols; $c++) {
            $to = $board->rows - 1;
            for ($r = $board->rows - 1; $r >= 0; $r--) {
                $value = $board->get(new Cell($c, $r));
                if ($value === null) {
                    continue;
                }
                if ($r !== $to) {
                    $board->set(new Cell($c, $to), $value);
                    $board->set(new Cell($c, $r), null);
                    $moves[] = new Move(new Cell($c, $r), new Cell($c, $to), $value);
                }
                $to--;
            }
        }

        return $moves;
    }
}
