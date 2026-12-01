<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\Catalog\LegacyCatalogBackfill;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class BackfillLegacyCatalog extends Command
{
    protected $signature = 'catalog:backfill-legacy
        {--apply : Persist the planned variants, images, and opening stock movements}';

    protected $description = 'Preview or idempotently import legacy product sizes, images, and aggregate stock';

    public function handle(LegacyCatalogBackfill $backfill): int
    {
        $apply = (bool) $this->option('apply');
        $report = [
            'mode' => $apply ? 'apply' : 'dry-run',
            'generated_at' => now()->toIso8601String(),
            'products' => [],
        ];

        Product::withTrashed()->orderBy('id')->chunkById(100, function ($products) use ($backfill, $apply, &$report): void {
            foreach ($products as $product) {
                $entry = $backfill->preview($product);

                if ($entry['issues'] !== []) {
                    $entry['status'] = 'skipped';
                } elseif ($apply) {
                    try {
                        $entry = [...$entry, ...$backfill->backfill($product), 'status' => 'applied'];
                    } catch (Throwable $exception) {
                        Log::error('Legacy catalog backfill failed for a product.', [
                            'product_id' => $product->id,
                            'exception' => $exception,
                        ]);
                        $entry['status'] = 'failed';
                        $entry['error'] = $exception->getMessage();
                    }
                } else {
                    $entry['status'] = 'planned';
                }

                $report['products'][] = $entry;
            }
        });

        $directory = storage_path('app/reports');
        File::ensureDirectoryExists($directory);
        $reportPath = $directory.'/catalog-backfill-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.json';
        $written = file_put_contents(
            $reportPath,
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );

        if ($written === false) {
            $this->error('Could not write the backfill report.');

            return self::FAILURE;
        }

        $failed = collect($report['products'])->whereIn('status', ['failed', 'skipped'])->count();
        $this->info(($apply ? 'Backfill applied' : 'Dry run complete').'. Report: '.$reportPath);
        $this->line('Products inspected: '.count($report['products']).'; skipped/failed: '.$failed.'.');

        foreach ($report['products'] as $entry) {
            if (in_array($entry['status'], ['failed', 'skipped'], true)) {
                $this->warn(sprintf(
                    'Product %s (%s): %s',
                    $entry['product_id'],
                    $entry['slug'],
                    implode(' ', $entry['issues'] ?? [$entry['error'] ?? 'Unknown error.']),
                ));
            }

            foreach ($entry['warnings'] ?? [] as $warning) {
                $this->warn(sprintf('Product %s (%s): %s', $entry['product_id'], $entry['slug'], $warning));
            }
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
