# game3d-grid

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

- **Cells:** cell (0, 0) is centred on `origin`. Columns run along +x; rows run along +z, or down the screen in `xy`.
- **Hex grids:** pointy-top, with odd rows pushed half a cell right.
- **Gravity:** pieces fall toward the last row.
- **Pathfinding:** costs per cell are optional. With costs, the search is Dijkstra.
