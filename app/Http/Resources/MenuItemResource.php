<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class MenuItemResource extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'label' => $this->label,
            'link' => $this->link,
            'parent_id' => $this->parent_id,
            'order' => $this->order,
            'children' => MenuItemResource::collection($this->whenLoaded('childrenMenu')),
            'icon' => $this->icon,
            'status' => $this->status,
        ];
    }
}
