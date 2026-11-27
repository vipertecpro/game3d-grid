<?php

namespace Vipertecpro\Game3dGrid;

/** A cell of a grid: column and row (a hex grid's in offset rows, odd rows pushed half a cell right). */
final readonly class Cell
{
    public function __construct(public int $col, public int $row) {}

    public function key(): string
    {
        return $this->col.','.$this->row;
    }

    public function equals(self $other): bool
    {
        return $this->col === $other->col && $this->row === $other->row;
    }

    /** @return array{int, int} */
    public function toArray(): array
    {
        return [$this->col, $this->row];
    }
}
