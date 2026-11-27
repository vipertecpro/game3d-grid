<?php

namespace Vipertecpro\Game3dGrid;

use InvalidArgumentException;

/**
 * Cells laid on a plane of the world: `xz` (a board on the ground, seen
 * from above) or `xy` (a 2D game's, facing a `camera2d`), at height or
 * depth `at`. Cell (0, 0) is centred on `origin`; columns run along +x, rows
 * along +z (xz) or -y (xy: row 0 at the top, as a screen reads).
 *
 * A square grid's cells are `cell` metres a side. A hex grid's are
 * pointy-top hexagons `cell` metres across their flats, in offset rows:
 * each odd row sits half a cell to the right.
 */
final readonly class Grid
{
    private function __construct(
        public string $shape,
        public int $cols,
        public int $rows,
        public float $cell,
        public float $originA,
        public float $originB,
        public string $plane,
        public float $at,
    ) {
        if ($cols < 1 || $rows < 1 || $cell <= 0.0) {
            throw new InvalidArgumentException('game3d-grid: a grid needs at least one column and row, and cells larger than 0');
        }
        if (! in_array($plane, ['xz', 'xy'], true)) {
            throw new InvalidArgumentException("game3d-grid: plane '{$plane}' is neither xz nor xy");
        }
    }

    /** @param  array{float|int, float|int}  $origin  where cell (0, 0) is centred, on the plane's two axes */
    public static function square(int $cols, int $rows, float $cell = 1.0, array $origin = [0, 0], string $plane = 'xz', float $at = 0.0): self
    {
        return new self('square', $cols, $rows, $cell, (float) $origin[0], (float) $origin[1], $plane, $at);
    }

    /** @param  array{float|int, float|int}  $origin */
    public static function hex(int $cols, int $rows, float $cell = 1.0, array $origin = [0, 0], string $plane = 'xz', float $at = 0.0): self
    {
        return new self('hex', $cols, $rows, $cell, (float) $origin[0], (float) $origin[1], $plane, $at);
    }

    public function isHex(): bool
    {
        return $this->shape === 'hex';
    }

    /** @return array{float, float} a cell's centre on the plane's two axes (b grows with the row) */
    private function centre(Cell $c): array
    {
        if (! $this->isHex()) {
            return [$this->originA + $c->col * $this->cell, $this->originB + $c->row * $this->cell];
        }
        $shift = ($c->row & 1) === 1 ? 0.5 : 0.0;

        return [$this->originA + ($c->col + $shift) * $this->cell, $this->originB + $c->row * $this->cell * sqrt(3) / 2];
    }

    /** @return array{float, float, float} a cell's centre in the world */
    public function toWorld(Cell $c): array
    {
        [$a, $b] = $this->centre($c);

        return $this->plane === 'xz' ? [$a, $this->at, $b] : [$a, 2 * $this->originB - $b, $this->at];
    }

    /** @param  array{float|int, float|int, float|int}  $world  the cell a point of the world is in, or null off the grid */
    public function toCell(array $world): ?Cell
    {
        $a = (float) $world[0];
        $b = $this->plane === 'xz' ? (float) $world[2] : 2 * $this->originB - (float) $world[1];
        if (! $this->isHex()) {
            $cell = new Cell((int) round(($a - $this->originA) / $this->cell), (int) round(($b - $this->originB) / $this->cell));

            return $this->inBounds($cell) ? $cell : null;
        }
        // The nearest centre of the few rows and columns about it.
        $rowHeight = $this->cell * sqrt(3) / 2;
        $row = (int) round(($b - $this->originB) / $rowHeight);
        $best = null;
        $bestDistance = INF;
        for ($r = $row - 1; $r <= $row + 1; $r++) {
            $col = (int) round(($a - $this->originA) / $this->cell - (($r & 1) === 1 ? 0.5 : 0.0));
            for ($q = $col - 1; $q <= $col + 1; $q++) {
                [$ca, $cb] = $this->centre(new Cell($q, $r));
                $d = ($ca - $a) ** 2 + ($cb - $b) ** 2;
                if ($d < $bestDistance) {
                    $bestDistance = $d;
                    $best = new Cell($q, $r);
                }
            }
        }

        return $best !== null && $this->inBounds($best) ? $best : null;
    }

    public function inBounds(Cell $c): bool
    {
        return $c->col >= 0 && $c->row >= 0 && $c->col < $this->cols && $c->row < $this->rows;
    }

    /** @return list<Cell> the cells next to one, on the grid (a square's 4, or 8 with diagonals; a hex's 6) */
    public function neighbours(Cell $c, bool $diagonal = false): array
    {
        if ($this->isHex()) {
            $odd = ($c->row & 1) === 1;
            $steps = $odd ? [[1, 0], [-1, 0], [0, -1], [1, -1], [0, 1], [1, 1]] : [[1, 0], [-1, 0], [-1, -1], [0, -1], [-1, 1], [0, 1]];
        } else {
            $steps = [[1, 0], [-1, 0], [0, 1], [0, -1]];
            if ($diagonal) {
                array_push($steps, [1, 1], [1, -1], [-1, 1], [-1, -1]);
            }
        }
        $out = [];
        foreach ($steps as [$dc, $dr]) {
            $n = new Cell($c->col + $dc, $c->row + $dr);
            if ($this->inBounds($n)) {
                $out[] = $n;
            }
        }

        return $out;
    }

    /** Steps between two cells: a square's without diagonals (Manhattan) or with them (Chebyshev); a hex's ring distance. */
    public function distance(Cell $a, Cell $b, bool $diagonal = false): int
    {
        if ($this->isHex()) {
            [$ax, $az] = self::cube($a);
            [$bx, $bz] = self::cube($b);
            $ay = -$ax - $az;
            $by = -$bx - $bz;

            return (int) max(abs($ax - $bx), abs($ay - $by), abs($az - $bz));
        }
        $dc = abs($a->col - $b->col);
        $dr = abs($a->row - $b->row);

        return $diagonal ? max($dc, $dr) : $dc + $dr;
    }

    /** @return list<Cell> every cell, row by row */
    public function cells(): array
    {
        $cells = [];
        for ($r = 0; $r < $this->rows; $r++) {
            for ($c = 0; $c < $this->cols; $c++) {
                $cells[] = new Cell($c, $r);
            }
        }

        return $cells;
    }

    /**
     * What `draggable` snaps to: the grid's own cell centres, so a piece let
     * go off the board goes back where it came from. A square's reach covers
     * its corners (half its diagonal), a hex's its points. The drop event's
     * `point` is a cell's place in {@see cells()}: {@see cellAt()} turns it
     * back into the cell. A grid past 4,096 cells snaps to its cell size from
     * cell (0, 0) instead (`cell` in the event), with no edge.
     *
     * @return array<string, mixed>
     */
    public function snap(): array
    {
        if (! $this->isHex() && $this->cols * $this->rows > 4096) {
            return ['grid' => $this->cell, 'origin' => [$this->originA, $this->originB], 'miss' => 'back'];
        }
        $reach = $this->isHex() ? $this->cell / sqrt(3) : $this->cell * M_SQRT1_2;

        return ['points' => array_map(fn (Cell $c): array => $this->toWorld($c), $this->cells()), 'within' => $reach + 1e-3, 'miss' => 'back'];
    }

    /** The cell a drop's `point` names (its place in {@see cells()}), or null. */
    public function cellAt(int $point): ?Cell
    {
        if ($point < 0 || $point >= $this->cols * $this->rows) {
            return null;
        }

        return new Cell($point % $this->cols, intdiv($point, $this->cols));
    }

    /** @return array{int, int} an offset (odd-r) cell as cube x and z */
    private static function cube(Cell $c): array
    {
        $x = $c->col - ($c->row - ($c->row & 1)) / 2;

        return [(int) $x, $c->row];
    }
}
