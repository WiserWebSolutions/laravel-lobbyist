<?php

namespace WiserWebSolutions\Lobbyist\Data;

use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Data;
use WiserWebSolutions\Lobbyist\Enums\Chamber;
use WiserWebSolutions\Lobbyist\Enums\StateEnum;

final class Committee extends Data
{
    #[Computed]
    public int|string $id;

    #[Computed]
    public string $name;

    #[Computed]
    public ?Chamber $chamber;

    #[Computed]
    public StateEnum $state;

    #[Computed]
    public ?string $parentId;

    #[Computed]
    public string $url;

    #[Computed]
    public bool $active;

    public function __construct(public array $meta)
    {
        $this->id = $meta['id'] ?? '';
        $this->name = (string) ($meta['name'] ?? '');
        $this->chamber = ($meta['chamber'] ?? null) instanceof Chamber ? $meta['chamber'] : Chamber::fromString($meta['chamber'] ?? null);
        $this->state = ($meta['state'] ?? null) instanceof StateEnum ? $meta['state'] : StateEnum::US;
        $this->parentId = isset($meta['parent_id']) ? (string) $meta['parent_id'] : null;
        $this->url = (string) ($meta['url'] ?? '');
        $this->active = (bool) ($meta['active'] ?? true);
    }
}
