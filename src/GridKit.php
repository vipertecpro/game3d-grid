<?php

namespace Vipertecpro\Game3dGrid;

use Vipertecpro\Game3d\Kit;
use Vipertecpro\Game3d\Scene;

/**
 * The grid add-on's kit: scene builders that place, drag, walk and drop
 * entities on a {@see Grid}, and an `arrived` event when a walk ends.
 */
final class GridKit implements Kit
{
    public function name(): string
    {
        return 'grid';
    }

    public function register(): void
    {
        // Pieces a finger carries and lets go on a cell (back where they were when off the grid).
        Scene::macro('gridDraggable', function (string $id, Grid $grid, array $models = [], array $entities = [], float $lift = 0.0): Scene {
            /** @var Scene $this */
            return $this->draggable($id, $models, $entities, $grid->plane, $grid->at, $lift, $grid->snap());
        });

        Scene::macro('gridPlace', function (string $entity, Grid $grid, Cell $cell, ?string $model = null): Scene {
            /** @var Scene $this */
            return $this->entity($entity, model: $model, position: $grid->toWorld($cell));
        });

        // Cell to cell along a path (Pathfinder::find), `$perCell` seconds a step; `arrived` at the end.
        // No path (Pathfinder::find gave null) or an empty one: nothing to walk.
        Scene::macro('gridWalk', function (string $entity, Grid $grid, ?array $cells, float $perCell = 0.25, ?string $id = null): Scene {
            /** @var Scene $this */
            if ($cells === null || $cells === []) {
                return $this;
            }
            $steps = [];
            $cells = array_values($cells);
            foreach (array_slice($cells, 1) as $k => $cell) {
                $steps[] = ['at' => round($k * $perCell, 4), 'commands' => [[
                    'cmd' => 'tween', 'id' => "walk-{$entity}", 'entity' => $entity, 'to' => ['position' => $grid->toWorld($cell)],
                    'duration' => $perCell, 'ease' => 'linear', 'report' => false,
                ]]];
            }
            $last = $cells === [] ? null : $cells[count($cells) - 1];
            $steps[] = ['at' => round(max(0, count($cells) - 1) * $perCell, 4), 'commands' => [[
                'cmd' => 'emit', 'name' => 'kit.grid.arrived', 'data' => ['entity' => $entity] + ($last === null ? [] : ['cell' => $last->toArray()]),
            ]]];

            return $this->sequence($id ?? "walk-{$entity}", $steps);
        });

        // A match cleared: each piece pops in turn. Each pop its own sequence ('#'), so a second never cuts a first short.
        Scene::macro('gridPop', function (array $entities, float $each = 0.04, float $scale = 0.3, string $id = 'grid-pop#'): Scene {
            /** @var Scene $this */
            return $this->stagger($id, [['cmd' => 'punch', 'entity' => '@each', 'scale' => $scale, 'duration' => 0.3]], entities: array_values($entities), each: $each);
        });

        /*
         * Pieces dropping to their new cells, landing with a bounce: `$moves`
         * is entity id => its new Cell (from Gravity::collapse's moves, the
         * game knowing which entity is on which cell).
         */
        Scene::macro('gridFall', function (Grid $grid, array $moves, float $duration = 0.35, string $ease = 'outBounce'): Scene {
            /** @var Scene $this */
            foreach ($moves as $entity => $cell) {
                $this->tween("fall-{$entity}", ['position' => $grid->toWorld($cell)], (string) $entity, $duration, ease: $ease, report: false);
            }

            return $this;
        });
    }

    public function events(): array
    {
        return ['arrived' => 'an entity walked by gridWalk() reached its last cell (`entity`, `cell` [col, row])'];
    }

    public function handle(string $event, array $data): void {}
}
