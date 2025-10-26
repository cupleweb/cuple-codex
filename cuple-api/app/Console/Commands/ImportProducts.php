<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;

class ImportProducts extends Command
{
    protected $signature = 'import:products';
    protected $description = 'Import products from CSV file into the database';

    public function handle()
    {
        $filePath = base_path('products.csv');

        if (!file_exists($filePath)) {
            $this->error("❌ File not found at {$filePath}");
            return;
        }

        $file = fopen($filePath, 'r');
        $header = fgetcsv($file); 

        $count = 0;
        while (($row = fgetcsv($file)) !== false) {
            $name = trim($row[0] ?? '');
            $price = (float) ($row[1] ?? 0);

            if ($name && $price > 0) {
                Product::updateOrCreate(
                    ['name' => $name],
                    ['price' => $price]
                );
                $count++;
            }
        }

        fclose($file);

        $this->info("✅ Successfully imported {$count} products from CSV.");
    }
}
