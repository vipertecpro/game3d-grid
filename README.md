# game3d-grid

![Latest version](https://img.shields.io/packagist/v/vipertecpro/game3d-grid) ![Tests](https://img.shields.io/badge/tests-run%20locally-lightgrey) ![PHP](https://img.shields.io/packagist/dependency-v/vipertecpro/game3d-grid/php) ![game3d](https://img.shields.io/badge/game3d-%5E2.1-informational) ![Platforms](https://img.shields.io/badge/platforms-Android-informational) ![Licence](https://img.shields.io/packagist/l/vipertecpro/game3d-grid) ![Downloads](https://img.shields.io/packagist/dt/vipertecpro/game3d-grid)

An add-on for game3d, a paid plugin for NativePHP Mobile sold at https://vipertecpro.com/products/game3d-engine (Android only). This add-on is free and MIT, and needs game3d to run. It is an independent project, not made or endorsed by NativePHP.

Grids for games made with game3d: board games, match-3, tactics, puzzles.
PHP only, MIT.

```php
use Vipertecpro\Game3dGrid\{Grid, Cell, Board, Matches, Cascade, Pathfinder, Turns};

$grid = Grid::square(8, 8, 1.0, origin: [-3.5, -3.5]);          // on the ground (xz)
$grid2d = Grid::hex(7, 6, 1.0, plane: 'xy');                     // facing a camera2d

$grid->toWorld(new Cell(2, 3));          // [x, y, z] of its centre
$grid->toCell([1.2, 0, -0.4]);           // the cell under a point, or null

$runs = Matches::find($board);           // rows and columns of 3+
$steps = Cascade::resolve($board, fn (Cell $c) => $kinds[array_rand($kinds)]);
$path = Pathfinder::find($grid, $from, $to, blocked: $walls);   // A*
$turns = Turns::of(['red', 'blue']);
```

The add-on's scene builders: `gridDraggable()` (snaps to the cells; a drop off the board goes back, and the `drag` event's `point` is a cell: `$grid->cellAt($point)`), `gridPlace()`,
`gridWalk()` (a path, cell by cell, then the `kit.grid.arrived` event),
`gridPop()` (pieces pop in turn) and `gridFall()` (pieces drop with a bounce).

## Install

This add-on needs a game3d licence. From your dashboard at vipertecpro.com, add the game3d Composer repository and key (the two `composer config` commands shown there), then:

```
composer require vipertecpro/game3d-grid
```

- **Cells:** cell (0, 0) is centred on `origin`. Columns run along +x; rows run along +z, or down the screen in `xy`.
- **Hex grids:** pointy-top, with odd rows pushed half a cell right.
- **Gravity:** pieces fall toward the last row.
- **Pathfinding:** costs per cell are optional. With costs, the search is Dijkstra.

## Testing

The tests need game3d ^2.1, which is not public, so they run where a licensed copy is
installed: add the game3d repository as in Install, then run `composer install` and
`vendor/bin/pest`.
