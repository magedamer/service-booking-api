<?php

namespace App\Http\Resources;

use App\Http\Resources\ServiceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProviderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'business_name' => $this->business_name,
            'phone' => $this->phone,
            'description' => $this->description,
            'address' => $this->address,
            'user' => [
                'name' => $this->user->name,
                'email' => $this->user->email,
            ],
            'services' => ServiceResource::collection($this->whenLoaded('services')),
            'created_at' => $this->created_at,
        ];
    }
}