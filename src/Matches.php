<?php

namespace Vipertecpro\Game3dGrid;

/** Runs of equal pieces on a square board, for match-3 and its kin. */
final class Matches
{
    /**
     * Every row and column run of at least `$min` equal, non-null pieces.
     * An L or a T is two runs sharing a cell; {@see cells()} joins them.
     *
     * @return list<Run>
     */
    public static function find(Board $board, int $min = 3): array
    {
        $runs = [];
        foreach ([[1, 0], [0, 1]] as [$dc, $dr]) {
            $outer = $dr === 0 ? $board->rows : $board->cols;
            $inner = $dr === 0 ? $board->cols : $board->rows;
            for ($o = 0; $o < $outer; $o++) {
                $start = 0;
                for ($i = 1; $i <= $inner; $i++) {
                    $at = fn (int $k): Cell => $dr === 0 ? new Cell($k, $o) : new Cell($o, $k);
                    $value = $board->get($at($start));
                    if ($i < $inner && $value !== null && $board->get($at($i)) === $value) {
                        continue;
                    }
                    if ($value !== null && $i - $start >= $min) {
                        $runs[] = new Run(array_map($at, range($start, $i - 1)), $value);
                    }
                    $start = $i;
                }
            }
        }

        return $runs;
    }

    /**
     * @param  list<Run>  $runs
     * @return list<Cell> the cells of the runs, each once
     */
    public static function cells(array $runs): array
    {
        $cells = [];
        foreach ($runs as $run) {
            foreach ($run->cells as $c) {
                $cells[$c->key()] = $c;
            }
        }

        return array_values($cells);
    }

    /** Whether swapping two neighbouring pieces would make a run: a board with no move needs a shuffle. */
    public static function hasMove(Board $board, int $min = 3): bool
    {
        for ($r = 0; $r < $board->rows; $r++) {
            for ($c = 0; $c < $board->cols; $c++) {
                foreach ([[1, 0], [0, 1]] as [$dc, $dr]) {
                    $a = new Cell($c, $r);
                    $b = new Cell($c + $dc, $r + $dr);
                    if (! $board->inBounds($b) || $board->get($a) === $board->get($b)) {
                        continue;
                    }
                    $board->swap($a, $b);
                    $found = self::find($board, $min) !== [];
                    $board->swap($a, $b);
                    if ($found) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
