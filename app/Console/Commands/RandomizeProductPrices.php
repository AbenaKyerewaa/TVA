<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('products:randomize-prices {--min=32000 : Minimum product price} {--max=144000 : Maximum product price}')]
#[Description('Randomize all product and variant prices within the specified luxury range')]
class RandomizeProductPrices extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $min = max(1, (int) $this->option('min'));
        $max = max($min, (int) $this->option('max'));
        $step = 500;

        $minStep = (int) ceil($min / $step);
        $maxStep = (int) floor($max / $step);

        if ($minStep > $maxStep) {
            $minStep = $min;
            $maxStep = $max;
            $step = 1;
        }

        $products = Product::all();
        $productsUpdated = 0;
        $variantsUpdated = 0;

        foreach ($products as $product) {
            $price = (float) (random_int($minStep, $maxStep) * $step);
            $compareAtPrice = $product->compare_at_price
                ? (float) round($price * (1 + (random_int(10, 20) / 100)), -2)
                : null;
            $costPrice = (float) round($price * 0.45, -2);

            $product->update([
                'price' => $price,
                'compare_at_price' => $compareAtPrice,
                'cost_price' => $costPrice,
            ]);
            $productsUpdated++;

            $variantsUpdated += ProductVariant::where('product_id', $product->id)
                ->update(['price' => $price]);
        }

        $lowest = number_format((float) Product::min('price'), 2);
        $highest = number_format((float) Product::max('price'), 2);

        $this->info("SUCCESS: Randomized {$productsUpdated} products and {$variantsUpdated} variants.");
        $this->line("Active price range in database: \${$lowest} – \${$highest}");

        return Command::SUCCESS;
    }
}
