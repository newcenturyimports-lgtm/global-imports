<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;

class ImportPrices extends Command
{
    protected $signature = 'catalog:import-prices
                            {file : CSV exported from the pricing worksheet}
                            {--dry-run : Show what would change without writing}';

    protected $description = 'Read prices back from the pricing worksheet into the catalogue';

    public function handle(): int
    {
        $path = $this->argument('file');

        if (! is_readable($path)) {
            $this->error("Can't read {$path}");

            return self::FAILURE;
        }

        $handle = fopen($path, 'r');
        $header = null;
        $updated = $skipped = $unknown = 0;

        while (($row = fgetcsv($handle)) !== false) {
            // The worksheet carries a title block and a worked example above the
            // table, both with their own header row, so the header is found by
            // its contents and re-read every time one appears rather than
            // assumed to be the first line.
            if (in_array('Slug', $row, true) && in_array('Price (USD)', $row, true)) {
                $header = array_flip($row);

                continue;
            }

            if ($header === null) {
                continue;
            }

            $slug  = trim($row[$header['Slug']] ?? '');
            $price = trim($row[$header['Price (USD)']] ?? '');

            // Blank line, or the worked example, whose slug is parenthesised.
            if ($slug === '' || str_starts_with($slug, '(')) {
                continue;
            }

            if ($price === '') {
                $skipped++;

                continue;
            }

            $value = (float) preg_replace('/[^0-9.]/', '', $price);

            if ($value <= 0) {
                $this->warn("  skipped {$slug}: couldn't read a price from \"{$price}\"");
                $skipped++;

                continue;
            }

            $product = Product::where('slug', $slug)->first();

            if (! $product) {
                $this->warn("  no product with slug {$slug}");
                $unknown++;

                continue;
            }

            $this->line(sprintf('  %-44s $%s', $product->name, number_format($value, 2)));

            if (! $this->option('dry-run')) {
                $product->update(['price' => $value]);
            }

            $updated++;
        }

        fclose($handle);

        if ($header === null) {
            $this->error('No header row found. Export the Pricing sheet as CSV, keeping its column titles.');

            return self::FAILURE;
        }

        $verb = $this->option('dry-run') ? 'would be priced' : 'priced';
        $this->newLine();
        $this->info("{$updated} {$verb}, {$skipped} left blank, {$unknown} unmatched.");

        if (! $this->option('dry-run') && $updated > 0) {
            $this->comment('Remaining without a price: '.Product::whereNull('price')->count());
        }

        return self::SUCCESS;
    }
}
