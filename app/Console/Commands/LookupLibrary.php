<?php

namespace App\Console\Commands;

use App\Catalog\Library;
use App\Catalog\PortCatalog;
use App\Catalog\Ref;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ports:lookup {query* : Repository URLs (including /tree/ paths), crate names, Go module paths or refs} {--json : Print JSON}')]
#[Description('Show whether a Rust or Go library is already listed, and where')]
class LookupLibrary extends Command
{
    /**
     * Execute the console command. Exits with 1 when any query isn't listed, so scripts can check it.
     */
    public function handle(PortCatalog $catalog): int
    {
        $results = collect($this->argument('query'))->mapWithKeys(function (string $query) use ($catalog): array {
            $libraries = $catalog->findLibraries($query);

            return [$query => [
                'listed' => $libraries->isNotEmpty(),
                'refs' => filter_var($query, FILTER_VALIDATE_URL) ? $catalog->languages()->map(fn ($language): string => Ref::forUrl($language->key, $query))->all() : [],
                'libraries' => $libraries->map(fn (Library $library): array => [
                    'ref' => $library->ref,
                    'data_file' => $library->dataFile,
                    'native' => $library->isNative(),
                    'relations' => array_map(fn ($relation): string => trim("{$relation->type->value} {$relation->target}".($relation->main ? ' (main entry)' : '')), $library->relations),
                ])->all(),
            ]];
        });

        if ($this->option('json')) {
            $this->line(json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            foreach ($results as $query => $result) {
                if (! $result['listed']) {
                    $this->line("<fg=yellow>not listed</> {$query}".($result['refs'] ? ' (would be '.implode(' or ', $result['refs']).')' : ''));

                    continue;
                }

                foreach ($result['libraries'] as $library) {
                    $this->line("<fg=green>listed</> {$query} as {$library['ref']}".($library['data_file'] ? " in {$library['data_file']}" : ''));

                    foreach ($library['relations'] as $relation) {
                        $this->line("    {$relation}");
                    }
                }
            }
        }

        return $results->every(fn (array $result): bool => $result['listed']) ? self::SUCCESS : self::FAILURE;
    }
}
