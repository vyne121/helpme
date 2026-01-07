<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ItemResource extends JsonResource
{
    public function toArray($request)
    {
        return ['id' => $this->id, 'item_name' => $this->name, // Átnevezhetjük a kulcsokat a válaszban
            'type' => $this->type, 'category' => strtoupper($this->category), // Formázhatjuk az adatot
// 'created_at' => $this->created_at, // Ha kihagyjuk, nem kerül a válaszba
        ];
    }
}