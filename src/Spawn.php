<?php

namespace Vipertecpro\Game3dGrid;

/** A new piece in an empty cell (a refill). */
final readonly class Spawn
{
    public function __construct(public Cell $cell, public mixed $value) {}
}
