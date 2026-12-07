<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\FindEquivalent;
use App\Mcp\Tools\GetCapability;
use App\Mcp\Tools\GetLibrary;
use App\Mcp\Tools\PlanComposerMigration;
use App\Mcp\Tools\SearchCatalog;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Laravel\Mcp\Server\Tool;

#[Name('Laravel across languages')]
#[Version('1.0.0')]
#[Instructions(<<<'TEXT'
A read-only catalog of Laravel packages across PHP, Rust (Laravel for Rust) and Go (Laravel for Go).
- To answer "what is the Rust or Go equivalent of a PHP package", call find_equivalent with its Composer name.
- To migrate an app, call plan_composer_migration with its composer.json.
- To browse what exists for a need, such as "roles and permissions", call search_catalog, then get_capability.
Each option says how it relates to the PHP package (port, similar, add-on, wire-compatible), whether the original
author made it (official), whether a reviewer verified it, and whether it is native to the framework. Prefer
official, verified, direct ports, and mention gaps to the user. Data comes from community pull requests and may lag.
TEXT)]
class CatalogServer extends Server
{
    /**
     * Also listed on the /agents page.
     *
     * @var list<class-string<Tool>>
     */
    public const TOOLS = [
        SearchCatalog::class,
        FindEquivalent::class,
        GetCapability::class,
        GetLibrary::class,
        PlanComposerMigration::class,
    ];

    protected array $tools = self::TOOLS;
}
