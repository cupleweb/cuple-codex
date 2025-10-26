<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use League\Csv\Reader;

class ImportWooExport extends Command
{
    protected $signature = 'import:woo-export';
    protected $description = 'Import products directly from WooCommerce exported CSV file';

    public function handle()
    {
        $path = storage_path('product.csv'); // ← اسم الملف

        if (!file_exists($path)) {
            $this->error("❌ File not found at: {$path}");
            return;
        }

        // قراءة الملف
        $csv = Reader::createFromPath($path, 'r');
        $csv->setHeaderOffset(0); // الصف الأول يحتوي أسماء الأعمدة
        $records = $csv->getRecords();
        $count = 0;

        foreach ($records as $row) {
            // نقرأ الأعمدة الأساسية من ملف WooCommerce
            $sku = trim($row['SKU'] ?? '');
            $name = trim($row['Name'] ?? '');
            $type = strtolower(trim($row['Type'] ?? ''));
            $price = (float) ($row['Sale price'] ?: $row['Regular price'] ?: 0);
            $stock = (int) ($row['Stock'] ?? 0);
            $barcode = $row['GTIN, UPC, EAN, or ISBN'] ?? null;
            $category = $row['Categories'] ?? null;
            $shortDesc = $row['Short description'] ?? null;
            $desc = $row['Description'] ?? null;
            $images = $row['Images'] ?? null;
            $brand = $row['Brands'] ?? null;

            // السمات (لون / مقاس)
            $attr1 = $row['Attribute 1 name'] ?? '';
            $attr1Value = $row['Attribute 1 value(s)'] ?? '';
            $attr2 = $row['Attribute 2 name'] ?? '';
            $attr2Value = $row['Attribute 2 value(s)'] ?? '';

            $attributes = [];
            if ($attr1 && $attr1Value) $attributes[$attr1] = $attr1Value;
            if ($attr2 && $attr2Value) $attributes[$attr2] = $attr2Value;

            // إنشاء أو تحديث المنتج
            Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'name' => $name,
                    'type' => $type,
                    'price' => $price,
                    'stock' => $stock,
                    'barcode' => $barcode,
                    'category' => $category,
                    'description' => $desc,
                    'short_description' => $shortDesc,
                    'images' => $images,
                    'brand' => $brand,
                    'attributes' => json_encode($attributes),
                ]
            );

            $count++;
        }

        $this->info("✅ Imported or updated {$count} products from product.csv.");
    }
}
