<?php

namespace App\Catalog;

use App\Enums\PortStatus;
use Illuminate\Support\Str;

class Port
{
    /**
     * @param  bool  $official  Whether the package's original author made this port; otherwise it is a community port.
     * @param  list<array{name: string, url: string, official: bool, relation: ?string, general_purpose: bool, wire_compatible: ?string}>  $alternatives  Other ports of, and packages similar to, the same package.
     * @param  ?string  $wireCompatible  What the port shares with the PHP package, such as its tables, when the two can run side by side.
     * @param  ?string  $relation  How the main entry relates to the package: "port" (the default) or "similar", for a replacement that isn't a port, like Sentry's own Go SDK.
     * @param  bool  $generalPurpose  Whether the main entry is a general library rather than one built for the framework.
     */
    public function __construct(
        public readonly PortStatus $status,
        public readonly ?string $name = null,
        public readonly ?string $url = null,
        public readonly ?string $notes = null,
        public readonly array $alternatives = [],
        public readonly bool $official = false,
        public readonly ?string $wireCompatible = null,
        public readonly ?string $relation = null,
        public readonly bool $generalPurpose = false,
    ) {}

    public static function needed(): self
    {
        return new self(PortStatus::NeedsPort);
    }

    /**
     * The status label, plus who made the port when there is one, e.g. "Ported · Official".
     */
    public function label(): string
    {
        if (! $this->status->isPort()) {
            return $this->status->label();
        }

        return $this->status->label().' · '.($this->official ? 'Official' : 'Community');
    }

    /**
     * The name without a github.com/{owner}/ prefix, so Go module paths stay short in the table.
     */
    public function shortName(): ?string
    {
        if ($this->name === null || ! str_starts_with($this->name, 'github.com/')) {
            return $this->name;
        }

        return Str::of($this->name)->after('github.com/')->after('/')->toString();
    }

    /**
     * @return array{status: string, name: ?string, url: ?string, official: bool, notes: ?string, wire_compatible: ?string, alternatives: list<array{name: string, url: string, official: bool, relation: ?string, general_purpose: bool, wire_compatible: ?string}>}
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status->value,
            'name' => $this->name,
            'url' => $this->url,
            'official' => $this->official,
            'notes' => $this->notes,
            'wire_compatible' => $this->wireCompatible,
            'alternatives' => $this->alternatives,
        ];
    }
}
