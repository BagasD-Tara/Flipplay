<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    use HasFactory;

    protected $table = 'media';

    protected $fillable = [
        'creator_id',
        'title',
        'media_type',
        'category',
        'genre',
        'release_year',
        'rating',
        'synopsis',
        'available',
        'total_episodes',
        'duration_minutes',
        'studio',
        'author',
        'total_chapters',
        'publisher',
        'thumbnail_path',
    ];

    protected function casts(): array
    {
        return [
            'creator_id' => 'integer',
            'release_year' => 'integer',
            'rating' => 'float',
            'available' => 'boolean',
            'total_episodes' => 'integer',
            'duration_minutes' => 'integer',
            'total_chapters' => 'integer',
        ];
    }

    /**
     * Creator yang membuat konten media ini.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * Pengguna yang menyimpan media ini ke dalam koleksinya.
     */

    //2. eloquent relasi
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'media_user')
            ->withTimestamps();
    }
}

