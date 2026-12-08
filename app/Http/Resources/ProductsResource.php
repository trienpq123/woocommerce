<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->title,
            'price' => $this->price,
            'sale_price' => $this->sale_price,
            'description' => $this->description,
            // 'category_id' =>$this->m,
            'image' => collect($this->image)->map(function ($image) {
                return asset('storage/'.$image);
            })->toArray(),
            'status' => $this->status,
            'slug' => $this->slug,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'meta_keywords' => $this->meta_keywords,
        ];
    }
}
