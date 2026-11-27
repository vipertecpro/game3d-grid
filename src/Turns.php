<?php

namespace Vipertecpro\Game3dGrid;

use InvalidArgumentException;

/** Whose turn it is, round after round; a player can be made to miss a turn. */
final class Turns
{
    private int $at = 0;

    private int $round = 1;

    /** @var array<string, int> turns each player still misses */
    private array $skips = [];

    /** @param  list<string>  $players */
    private function __construct(private readonly array $players)
    {
        if ($players === []) {
            throw new InvalidArgumentException('game3d-grid: turns need at least one player');
        }
    }

    /** @param  list<string>  $players */
    public static function of(array $players): self
    {
        return new self(array_values($players));
    }

    public function current(): string
    {
        return $this->players[$this->at];
    }

    /** The next player who is not missing a turn (theirs used up as it is passed). */
    public function next(): string
    {
        for ($tries = 0; $tries <= count($this->players) * 64; $tries++) {
            $this->at++;
            if ($this->at >= count($this->players)) {
                $this->at = 0;
                $this->round++;
            }
            $player = $this->players[$this->at];
            if (($this->skips[$player] ?? 0) > 0) {
                $this->skips[$player]--;

                continue;
            }

            return $player;
        }

        return $this->current();
    }

    /** `$player` misses their next `$turns` turns. */
    public function skip(string $player, int $turns = 1): void
    {
        $this->skips[$player] = ($this->skips[$player] ?? 0) + max(0, $turns);
    }

    public function round(): int
    {
        return $this->round;
    }

    /** @return array{players: list<string>, at: int, round: int, skips: array<string, int>} */
    public function toArray(): array
    {
        return ['players' => $this->players, 'at' => $this->at, 'round' => $this->round, 'skips' => $this->skips];
    }

    /** @param  array{players: list<string>, at?: int, round?: int, skips?: array<string, int>}  $saved */
    public static function fromArray(array $saved): self
    {
        $turns = new self(array_values($saved['players']));
        $turns->at = max(0, min(count($turns->players) - 1, (int) ($saved['at'] ?? 0)));
        $turns->round = max(1, (int) ($saved['round'] ?? 1));
        $turns->skips = array_map('intval', $saved['skips'] ?? []);

        return $turns;
    }
}
