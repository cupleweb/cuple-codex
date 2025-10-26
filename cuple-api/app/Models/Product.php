<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    // 🔹 ضمان التحويلات تلقائيًا
    protected $casts = [
        'price' => 'float',
        'stock' => 'integer',
        'attributes' => 'array', // لأننا خزّناها JSON
    ];

    // 🔹 Scopes بسيطة تنظّف الاستعلام
    public function scopeSearch($q, $term)
    {
        if (!$term) return $q;
        return $q->where(function($qq) use ($term) {
            $qq->where('name', 'like', "%{$term}%")
               ->orWhere('sku', 'like', "%{$term}%")
               ->orWhere('category', 'like', "%{$term}%");
        });
    }

    public function scopeCategory($q, $cat)
    {
        if (!$cat) return $q;
        return $q->where('category', 'like', "%{$cat}%");
    }

    public function scopeBrand($q, $brand)
    {
        if (!$brand) return $q;
        return $q->where('brand', 'like', "%{$brand}%");
    }

    public function scopePriceBetween($q, $min, $max)
    {
        if ($min !== null) $q->where('price', '>=', (float)$min);
        if ($max !== null) $q->where('price', '<=', (float)$max);
        return $q;
    }

    public function scopeInStock($q, $flag)
    {
        if ($flag === null) return $q;
        return $flag ? $q->where('stock', '>', 0) : $q->where('stock', '<=', 0);
    }
}
