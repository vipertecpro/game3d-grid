<?php

namespace Vipertecpro\Game3dGrid;

/** One round of a cascade: the runs cleared, the pieces that fell, the new ones. */
final readonly class Step
{
    /**
     * @param  list<Run>  $runs
     * @param  list<Move>  $moves
     * @param  list<Spawn>  $spawns
     */
    public function __construct(public array $runs, public array $moves, public array $spawns) {}
}
