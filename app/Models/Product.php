<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['category_id', 'name', 'description', 'price', 'image', 'stock', 'discount_percent'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function effectivePrice(): float
    {
        $price = (float) $this->price;
        $discount = (int) ($this->discount_percent ?? 0);

        if ($discount > 0) {
            return round($price - ($price * $discount / 100), 2);
        }

        return round($price, 2);
    }

    public function imageUrl(): string
    {
        if (empty($this->image)) {
            return asset('images/logo.jpg');
        }

        if (str_starts_with($this->image, 'data:')) {
            return route('image.product', $this->id);
        }

        if (str_starts_with($this->image, 'http')) {
            return $this->image;
        }

        return asset($this->image);
    }
}
