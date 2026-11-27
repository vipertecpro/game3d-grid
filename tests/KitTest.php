<?php

use Vipertecpro\Game3d\Doctor;
use Vipertecpro\Game3d\DoctorLevel;
use Vipertecpro\Game3d\Game3d;
use Vipertecpro\Game3d\KitRegistry;
use Vipertecpro\Game3d\Scene;
use Vipertecpro\Game3dGrid\Cell;
use Vipertecpro\Game3dGrid\Grid;
use Vipertecpro\Game3dGrid\GridKit;

beforeEach(function () {
    KitRegistry::add(new GridKit);
});

it('gives scenes builders that drag, place, walk, pop and drop on a grid', function () {
    $grid = Grid::square(4, 4, 1.0, [0, 0]);
    $commands = (new Scene(new Game3d, 'w'))
        ->gridDraggable('pieces', $grid, models: ['piece'], lift: 0.2)
        ->gridPlace('p1', $grid, new Cell(1, 2), 'piece')
        ->gridWalk('hero', $grid, [new Cell(0, 0), new Cell(1, 0), new Cell(1, 1)], perCell: 0.2)
        ->gridPop(['p1', 'p2'])
        ->gridFall($grid, ['p1' => new Cell(1, 3)])
        ->toArray();

    expect($commands[0])->toMatchArray(['cmd' => 'draggable', 'id' => 'pieces', 'models' => ['piece'], 'lift' => 0.2])
        ->and($commands[0]['snap']['points'])->toHaveCount(16)->and($commands[0]['snap']['miss'])->toBe('back')
        ->and($commands[1])->toBe(['cmd' => 'entity', 'id' => 'p1', 'model' => 'piece', 'position' => [1.0, 0.0, 2.0]])
        ->and($commands[2]['cmd'])->toBe('sequence')
        ->and(array_column($commands[2]['steps'], 'at'))->toBe([0.0, 0.2, 0.4])
        ->and($commands[2]['steps'][1]['commands'][0]['to'])->toBe(['position' => [1.0, 0.0, 1.0]])
        ->and($commands[2]['steps'][2]['commands'][0])->toBe(['cmd' => 'emit', 'name' => 'kit.grid.arrived', 'data' => ['entity' => 'hero', 'cell' => [1, 1]]])
        ->and($commands[3])->toMatchArray(['cmd' => 'stagger', 'id' => 'grid-pop#', 'entities' => ['p1', 'p2']])
        ->and($commands[4])->toMatchArray(['cmd' => 'tween', 'id' => 'fall-p1', 'entity' => 'p1', 'to' => ['position' => [1.0, 0.0, 3.0]], 'ease' => 'outBounce']);
});

it('walks nowhere when there is no path, rather than failing', function () {
    $scene = (new Scene(new Game3d, 'w'))->gridWalk('hero', Grid::square(3, 3), null)->gridWalk('hero', Grid::square(3, 3), []);

    expect($scene->toArray())->toBe([]);
});

it('is listed by game3d:doctor as an add-on with its kit', function () {
    $app = sys_get_temp_dir().'/game3d-grid-kit-'.bin2hex(random_bytes(6));
    mkdir($app.'/vendor/composer', 0777, true);
    file_put_contents($app.'/vendor/composer/installed.json', json_encode(['packages' => [[
        'name' => 'vipertecpro/game3d-grid', 'version' => '0.1.0', 'require' => ['vipertecpro/game3d' => '0.1.0'],
        'extra' => ['game3d' => ['kit' => GridKit::class]],
    ]]]));
    $findings = (new Doctor($app, $app, [], [], false, ['vipertecpro/game3d' => '0.1.0']))->findings(['addons']);

    expect(array_filter($findings, fn ($f) => str_contains($f->message, 'vipertecpro/game3d-grid') && $f->level === DoctorLevel::Ok))->not->toBeEmpty();
});
