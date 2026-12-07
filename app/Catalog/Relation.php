<?php

namespace App\Catalog;

use App\Enums\RelationType;

/**
 * A typed link from a Rust or Go library to another package.
 */
class Relation
{
    /**
     * @param  string  $target  The ref of the related package, e.g. "php:spatie/laravel-permission".
     * @param  bool  $main  Whether the library is the main entry for the target in its package file.
     * @param  bool  $official  Whether the target's original author made the library.
     */
    public function __construct(
        public readonly RelationType $type,
        public readonly string $target,
        public readonly ?string $notes = null,
        public readonly bool $main = false,
        public readonly bool $official = false,
    ) {}

    /**
     * @return array{type: string, target: string, notes: ?string, main: bool, official: bool}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'target' => $this->target,
            'notes' => $this->notes,
            'main' => $this->main,
            'official' => $this->official,
        ];
    }
}
