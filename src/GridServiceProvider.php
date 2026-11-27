<?php

namespace Vipertecpro\Game3dGrid;

use Illuminate\Support\ServiceProvider;
use Vipertecpro\Game3d\Facades\Game3d;

final class GridServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Game3d::kit(new GridKit);
    }
}
