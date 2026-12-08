<?php

namespace App\Console\Commands;

use App\Services\Security\HtmlSanitizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-off cleanup of rich HTML stored before SEC-25 (products.description,
 * articles.content). Reads raw column values (bypassing model casts) and
 * writes back the sanitized HTML only when it changed.
 */
class SanitizeContentCommand extends Command
{
    protected $signature = 'content:sanitize {--dry-run : Only report rows that would change}';

    protected $description = 'Sanitize stored admin HTML (products.description, articles.content)';

    /** table => html column */
    private const TARGETS = [
        'products' => 'description',
        'articles' => 'content',
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        foreach (self::TARGETS as $table => $column) {
            $changed = 0;

            DB::table($table)
                ->select(['id', $column])
                ->whereNotNull($column)
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($table, $column, $dryRun, &$changed) {
                    foreach ($rows as $row) {
                        $raw = (string) $row->{$column};
                        $clean = (string) HtmlSanitizer::clean($raw);

                        if ($clean === $raw) {
                            continue;
                        }

                        $changed++;

                        if (! $dryRun) {
                            DB::table($table)->where('id', $row->id)->update([$column => $clean]);
                        }
                    }
                });

            $this->info(sprintf('%s.%s: %d row(s) %s', $table, $column, $changed, $dryRun ? 'would change' : 'sanitized'));
        }

        return self::SUCCESS;
    }
}
