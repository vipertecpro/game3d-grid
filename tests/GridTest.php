<?php

use Vipertecpro\Game3dGrid\Cell;
use Vipertecpro\Game3dGrid\Grid;

it('puts a square grid\'s cells on the ground and finds the cell under a point', function () {
    $grid = Grid::square(8, 8, 1.5, [-5.25, -5.25]);

    expect($grid->toWorld(new Cell(0, 0)))->toBe([-5.25, 0.0, -5.25])
        ->and($grid->toWorld(new Cell(7, 2)))->toBe([5.25, 0.0, -2.25])
        ->and($grid->toCell([5.0, 9.0, -2.6]))->toEqual(new Cell(7, 2))
        ->and($grid->toCell([20.0, 0.0, 0.0]))->toBeNull();
});

it('lays a 2D grid in the xy plane, row 0 at the top', function () {
    $grid = Grid::square(4, 3, 1.0, [0, 0], 'xy', at: 0.5);

    expect($grid->toWorld(new Cell(2, 1)))->toBe([2.0, -1.0, 0.5])
        ->and($grid->toCell([2.2, -0.9, 0.0]))->toEqual(new Cell(2, 1));
});

it('round-trips every cell of a hex grid, both planes', function (string $plane) {
    $grid = Grid::hex(6, 5, 1.0, [1, 2], $plane);
    foreach ($grid->cells() as $cell) {
        $world = $grid->toWorld($cell);
        expect($grid->toCell([$world[0] + 0.2, $world[1] + ($plane === 'xy' ? 0.15 : 0), $world[2] + ($plane === 'xz' ? 0.15 : 0)]))->toEqual($cell);
    }
})->with(['xz', 'xy']);

it('counts neighbours and distance on squares and hexes', function () {
    $square = Grid::square(5, 5);
    $hex = Grid::hex(5, 5);

    expect($square->neighbours(new Cell(2, 2)))->toHaveCount(4)
        ->and($square->neighbours(new Cell(2, 2), diagonal: true))->toHaveCount(8)
        ->and($square->neighbours(new Cell(0, 0)))->toHaveCount(2)
        ->and($square->distance(new Cell(0, 0), new Cell(3, 4)))->toBe(7)
        ->and($square->distance(new Cell(0, 0), new Cell(3, 4), diagonal: true))->toBe(4)
        ->and($hex->neighbours(new Cell(2, 2)))->toHaveCount(6)
        ->and($hex->neighbours(new Cell(2, 1)))->toHaveCount(6)
        ->and($hex->distance(new Cell(0, 0), new Cell(2, 2)))->toBe(3);
});

it('snaps a very large square grid to its cell size instead of listing every centre', function () {
    expect(Grid::square(100, 100, 2.0, [1, 1])->snap())->toBe(['grid' => 2.0, 'origin' => [1.0, 1.0], 'miss' => 'back'])
        ->and(Grid::hex(2, 2)->snap()['points'])->toHaveCount(4);
});

it('refuses a grid it cannot make', function () {
    Grid::square(0, 3);
})->throws(InvalidArgumentException::class);

it('snaps squares to their own cell centres, so a drop off the board goes back', function () {
    $snap = Grid::square(2, 3, 2.0, [1, 1])->snap();

    expect($snap['points'])->toHaveCount(6)
        ->and($snap['points'][0])->toBe([1.0, 0.0, 1.0])
        ->and($snap['within'])->toBeGreaterThan(1.41)->toBeLessThan(1.5)
        ->and($snap['miss'])->toBe('back')
        ->and(Grid::hex(2, 2, 1.0)->snap()['within'])->toBeGreaterThan(0.577)->toBeLessThan(0.58);
});

it('turns a drop\'s point back into its cell, in either plane', function (string $plane) {
    $grid = Grid::square(4, 3, 1.0, [0, 0], $plane);

    expect($grid->cellAt(6))->toEqual(new Cell(2, 1))
        ->and($grid->toCell($grid->snap()['points'][6]))->toEqual(new Cell(2, 1))
        ->and($grid->cellAt(99))->toBeNull();
})->with(['xz', 'xy']);
