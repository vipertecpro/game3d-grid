<?php

use Vipertecpro\Game3dGrid\Cell;
use Vipertecpro\Game3dGrid\Grid;
use Vipertecpro\Game3dGrid\Pathfinder;
use Vipertecpro\Game3dGrid\Turns;

it('finds a shortest path round a wall', function () {
    $grid = Grid::square(5, 5);
    $wall = [new Cell(2, 0), new Cell(2, 1), new Cell(2, 2), new Cell(2, 3)];
    $path = Pathfinder::find($grid, new Cell(0, 0), new Cell(4, 0), blocked: $wall);

    expect($path)->not->toBeNull()
        ->and(count($path))->toBe(13)
        ->and(array_filter($path, fn (Cell $c) => in_array($c, $wall)))->toBe([])
        ->and($path[0])->toEqual(new Cell(0, 0))->and(end($path))->toEqual(new Cell(4, 0));
});

it('takes the cheaper way when cells cost more, and none when a cell is shut off', function () {
    $grid = Grid::square(3, 3);
    $mud = fn (Cell $c) => $c->col === 1 && $c->row < 2 ? 10 : 1;
    $path = Pathfinder::find($grid, new Cell(0, 0), new Cell(2, 0), $mud);
    $boxed = Pathfinder::find($grid, new Cell(0, 0), new Cell(2, 2), blocked: [new Cell(1, 0), new Cell(1, 1), new Cell(1, 2)]);

    expect(array_map(fn (Cell $c) => $c->toArray(), $path))->toBe([[0, 0], [0, 1], [0, 2], [1, 2], [2, 2], [2, 1], [2, 0]])
        ->and($boxed)->toBeNull()
        ->and(Pathfinder::find($grid, new Cell(0, 0), new Cell(9, 9)))->toBeNull();
});

it('walks diagonally when allowed, and on a hex grid', function () {
    expect(Pathfinder::find(Grid::square(4, 4), new Cell(0, 0), new Cell(3, 3), diagonal: true))->toHaveCount(4)
        ->and(Pathfinder::find(Grid::hex(5, 5), new Cell(0, 0), new Cell(2, 2)))->toHaveCount(4);
});

it('takes turns round after round, and a player can miss one', function () {
    $turns = Turns::of(['red', 'blue', 'green']);
    $turns->skip('blue');
    $order = [$turns->current(), $turns->next(), $turns->next(), $turns->next()];
    $again = Turns::fromArray($turns->toArray());

    expect($order)->toBe(['red', 'green', 'red', 'blue'])
        ->and($turns->round())->toBe(2)
        ->and($again->current())->toBe('blue')->and($again->round())->toBe(2);
});
