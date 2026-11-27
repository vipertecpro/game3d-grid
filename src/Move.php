<?php

namespace Vipertecpro\Game3dGrid;

/** A piece moved from one cell to another (gravity). */
final readonly class Move
{
    public function __construct(public Cell $from, public Cell $to, public mixed $value) {}
}
