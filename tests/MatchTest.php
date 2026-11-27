<?php

use Vipertecpro\Game3dGrid\Board;
use Vipertecpro\Game3dGrid\Cascade;
use Vipertecpro\Game3dGrid\Cell;
use Vipertecpro\Game3dGrid\Gravity;
use Vipertecpro\Game3dGrid\Matches;

function board(array $rows): Board
{
    return Board::fromArray(array_map(fn (string $row) => array_map(fn (string $c) => $c === '.' ? null : $c, str_split($row)), $rows));
}

it('finds row and column runs of three or more, an L as two runs sharing a cell', function () {
    $b = board([
        'AAAB',
        'ACBB',
        'ACCB',
    ]);
    $runs = Matches::find($b);

    expect($runs)->toHaveCount(3)
        ->and(array_map(fn ($r) => [$r->value, count($r->cells)], $runs))->toBe([['A', 3], ['A', 3], ['B', 3]])
        ->and(Matches::cells($runs))->toHaveCount(8);
});

it('ignores empty cells and runs shorter than asked', function () {
    expect(Matches::find(board(['...', 'AA.'])))->toBe([])
        ->and(Matches::find(board(['AAAA']), min: 5))->toBe([]);
});

it('lets pieces fall to the last row and reports each move', function () {
    $b = board([
        'A.',
        '.B',
        '..',
    ]);
    $moves = Gravity::collapse($b);

    expect($b->toArray())->toBe([[null, null], [null, null], ['A', 'B']])
        ->and(array_map(fn ($m) => [$m->from->toArray(), $m->to->toArray(), $m->value], $moves))->toBe([[[0, 0], [0, 2], 'A'], [[1, 1], [1, 2], 'B']]);
});

it('cascades until the board is still, and stops at its limit when the refill keeps matching', function () {
    $b = board([
        'BCD',
        'AAA',
        'CDB',
    ]);
    $kinds = ['E', 'F', 'G'];
    $n = 0;
    $steps = Cascade::resolve($b, function () use ($kinds, &$n) {
        return $kinds[$n++ % 3];
    });

    expect($steps)->toHaveCount(1)->and(Matches::find($b))->toBe([])
        ->and(count(Cascade::resolve(board(['AAA']), fn () => 'A', limit: 4)))->toBe(4);
});

it('knows a board with a move from one with none', function () {
    expect(Matches::hasMove(board(['AAB', 'CDA'])))->toBeTrue()
        ->and(Matches::hasMove(board(['AB', 'CD'])))->toBeFalse();
});

it('round-trips a board for a save', function () {
    $b = board(['AB.', 'CDE']);
    $b->swap(new Cell(0, 0), new Cell(2, 1));

    expect(Board::fromArray($b->toArray())->toArray())->toBe([['E', 'B', null], ['C', 'D', 'A']]);
});
