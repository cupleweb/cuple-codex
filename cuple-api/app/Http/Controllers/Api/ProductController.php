<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        // باراميترات مثل Woo:
        // ?page=1&per_page=16&orderby=price&order=desc&category=Bags&brand=Cuple&q=slippers&min_price=50&max_price=500&in_stock=1
        $perPage   = (int)($request->integer('per_page') ?: 16);    // ووردبريس الافتراضي 16
        $orderby   = $request->input('orderby', 'date');           // date|price|name|rand
        $order     = strtolower($request->input('order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $category  = $request->input('category');                  // نص الفئة
        $brand     = $request->input('brand');                     // العلامة التجارية
        $q         = $request->input('q');                         // بحث عام
        $minPrice  = $request->input('min_price');                 // حد أدنى للسعر
        $maxPrice  = $request->input('max_price');                 // حد أعلى للسعر
        $inStock   = $request->has('in_stock') ? (int)$request->input('in_stock') : null; // 1 or 0

        $query = Product::query()
            ->select('id','name','price','images','sku','category','brand','stock','type','attributes','description','short_description');

        // فلاتر
        $query->search($q)
              ->category($category)
              ->brand($brand)
              ->priceBetween($minPrice, $maxPrice)
              ->inStock($inStock);

        // فرز مثل Woo
        switch ($orderby) {
            case 'price':
                $query->orderBy('price', $order);
                break;
            case 'name':
                $query->orderBy('name', $order);
                break;
            case 'rand':
                $query->inRandomOrder();
                break;
            case 'date':
            default:
                // الأحدث أولاً مثل Woo (date/newness)
                $query->orderBy('id', $order); // أو created_at لو موجود
                break;
        }

        /** @var LengthAwarePaginator $paginator */
        $paginator = $query->paginate($perPage);

        // تجهيز الصور: أول صورة كرئيسية + باقي الصور كمعرض
        $items = collect($paginator->items())->map(function ($p) {
            $images = (string)($p->images ?? '');
            // Woo CSV عادة يفصل الصور بـ "," أو "|"
            $parts  = array_filter(array_map('trim', preg_split('/[|,]/', $images)));
            $featured = $parts[0] ?? null;
            $gallery  = $parts ? array_values(array_slice($parts, 1)) : [];

            return [
                'id'        => $p->id,
                'sku'       => $p->sku,
                'name'      => $p->name,
                'price'     => (float)$p->price,
                'stock'     => (int)$p->stock,
                'type'      => $p->type,
                'category'  => $p->category,
                'brand'     => $p->brand,
                'attributes'=> $p->attributes,     // مصفوفة (casted)
                'short_description' => $p->short_description,
                'description'       => $p->description,
                'featured_image'    => $featured,  // لصورة الكرت
                'gallery'           => $gallery,   // للصفحة التفصيلية
            ];
        });

        // نص شبيه بووردبريس: "Showing 1–16 of 1025 results"
        $resultText = sprintf(
            'Showing %d–%d of %d results',
            $paginator->firstItem() ?: 0,
            $paginator->lastItem()  ?: 0,
            $paginator->total()
        );

        return response()->json([
            'data' => $items,
            'meta' => [
                'total'         => $paginator->total(),
                'per_page'      => $paginator->perPage(),
                'current_page'  => $paginator->currentPage(),
                'last_page'     => $paginator->lastPage(),
                'from'          => $paginator->firstItem(),
                'to'            => $paginator->lastItem(),
                'result_count_text' => $resultText,
                'applied' => [
                    'orderby'   => $orderby,
                    'order'     => $orderby === 'rand' ? null : $order,
                    'category'  => $category,
                    'brand'     => $brand,
                    'q'         => $q,
                    'min_price' => $minPrice,
                    'max_price' => $maxPrice,
                    'in_stock'  => $inStock,
                ],
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last'  => $paginator->url($paginator->lastPage()),
                'prev'  => $paginator->previousPageUrl(),
                'next'  => $paginator->nextPageUrl(),
            ],
        ]);
    }
}
