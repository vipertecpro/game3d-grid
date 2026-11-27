<?php

namespace Vipertecpro\Game3dGrid;

/** A line of equal pieces: its cells and what they hold. */
final readonly class Run
{
    /** @param  list<Cell>  $cells */
    public function __construct(public array $cells, public mixed $value) {}
}
