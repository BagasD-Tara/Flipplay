<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */

    //4. api resource termasuk whenloaded
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'creator_id' => $this->creator_id,
            'creator' => new UserResource($this->whenLoaded('creator')),
            'title' => $this->title,
            'media_type' => $this->media_type,
            'category' => $this->category,
            'genre' => $this->genre,
            'release_year' => $this->release_year,
            'rating' => $this->rating,
            'synopsis' => $this->synopsis,
            'available' => $this->available,
            'total_episodes' => $this->when($this->media_type === 'Streaming Video', $this->total_episodes),
            'duration_minutes' => $this->when($this->media_type === 'Streaming Video', $this->duration_minutes),
            'studio' => $this->when($this->media_type === 'Streaming Video', $this->studio),
            'author' => $this->when($this->media_type === 'Digital Reading', $this->author),
            'total_chapters' => $this->when($this->media_type === 'Digital Reading', $this->total_chapters),
            'publisher' => $this->when($this->media_type === 'Digital Reading', $this->publisher),
            'thumbnail_path' => $this->thumbnail_path,
            'thumbnail_url' => $this->thumbnail_path
                ? asset('storage/'.ltrim($this->thumbnail_path, '/'))
                : null,
            'users_count' => $this->whenCounted('users'),
            'users' => UserResource::collection($this->whenLoaded('users')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

