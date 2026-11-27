<?php

namespace Vipertecpro\Game3dGrid;

/** What is on each cell of a grid's size (null: empty): pieces, tiles, owners. */
final class Board
{
    /** @var array<int, array<int, mixed>> rows of columns */
    private array $values;

    public function __construct(public readonly int $cols, public readonly int $rows, mixed $fill = null)
    {
        $this->values = array_fill(0, $rows, array_fill(0, $cols, $fill));
    }

    public static function for(Grid $grid, mixed $fill = null): self
    {
        return new self($grid->cols, $grid->rows, $fill);
    }

    public function inBounds(Cell $c): bool
    {
        return $c->col >= 0 && $c->row >= 0 && $c->col < $this->cols && $c->row < $this->rows;
    }

    public function get(Cell $c): mixed
    {
        return $this->inBounds($c) ? $this->values[$c->row][$c->col] : null;
    }

    public function set(Cell $c, mixed $value): void
    {
        if ($this->inBounds($c)) {
            $this->values[$c->row][$c->col] = $value;
        }
    }

    public function swap(Cell $a, Cell $b): void
    {
        $held = $this->get($a);
        $this->set($a, $this->get($b));
        $this->set($b, $held);
    }

    /** @return list<list<mixed>> rows of columns, for a save */
    public function toArray(): array
    {
        return array_values(array_map('array_values', $this->values));
    }

    /** @param  list<list<mixed>>  $rows */
    public static function fromArray(array $rows): self
    {
        $board = new self(count($rows[0] ?? []), count($rows));
        foreach (array_values($rows) as $r => $row) {
            foreach (array_values($row) as $c => $value) {
                $board->values[$r][$c] = $value;
            }
        }

        return $board;
    }
}
