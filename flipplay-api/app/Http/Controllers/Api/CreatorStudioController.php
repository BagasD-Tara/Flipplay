<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Requests\UploadThumbnailRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class CreatorStudioController extends Controller
{
    /**
     * Menampilkan daftar konten di Creator Studio (khusus role creator).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Media::query()->with('creator')->withCount('users');

        if ($request->boolean('mine')) {
            $query->where('creator_id', auth('api')->id());
        }

        $titleFilter = $request->query('title', $request->query('search'));
        if (is_string($titleFilter) && trim($titleFilter) !== '') {
            $query->where('title', 'like', '%'.trim($titleFilter).'%');
        }

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        if ($request->has('available')) {
            $query->where('available', filter_var($request->query('available'), FILTER_VALIDATE_BOOLEAN));
        }

        return MediaResource::collection($query->orderBy('id')->get())
            ->additional([
                'message' => 'Daftar konten Creator Studio berhasil diambil.',
            ]);
    }

    /**
     * Membuat konten baru di Creator Studio (beserta upload thumbnail opsional ke disk public).
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = $request->safe()->except(['thumbnail']);
        $data['creator_id'] = auth('api')->id();

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media = Media::create($data);
        $media->load('creator');

        return (new MediaResource($media))
            ->additional([
                'message' => 'Konten berhasil dibuat di Creator Studio.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Menampilkan detail satu konten di Creator Studio.
     */
    public function show(Media $media): MediaResource
    {
        $media->load(['creator', 'users'])->loadCount('users');

        return (new MediaResource($media))
            ->additional([
                'message' => 'Detail konten Creator Studio berhasil diambil.',
            ]);
    }

    /**
     * Memperbarui konten di Creator Studio (mendukung penggantian thumbnail via multipart form-data).
     */
    public function update(UpdateMediaRequest $request, Media $media): MediaResource
    {
        $data = $request->safe()->except(['thumbnail']);

        if ($request->hasFile('thumbnail')) {
            if ($media->thumbnail_path) {
                Storage::disk('public')->delete($media->thumbnail_path);
            }

            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media->update($data);

        return (new MediaResource($media->fresh()->load('creator')))
            ->additional([
                'message' => 'Konten Creator Studio berhasil diperbarui.',
            ]);
    }

    /**
     * Endpoint khusus untuk mengunggah atau mengganti thumbnail konten ke disk public.
     */
    public function uploadThumbnail(UploadThumbnailRequest $request, Media $media): MediaResource
    {
        if ($media->thumbnail_path) {
            Storage::disk('public')->delete($media->thumbnail_path);
        }

        $path = $request->file('thumbnail')->store('thumbnails', 'public');
        $media->update(['thumbnail_path' => $path]);

        return (new MediaResource($media->fresh()->load('creator')))
            ->additional([
                'message' => 'Thumbnail konten berhasil diunggah.',
            ]);
    }

    /**
     * Menghapus konten dari Creator Studio beserta file thumbnail di storage public.
     */
    public function destroy(Media $media): JsonResponse
    {
        $title = $media->title;

        if ($media->thumbnail_path) {
            Storage::disk('public')->delete($media->thumbnail_path);
        }

        $media->delete();

        return response()->json([
            'message' => "Konten '{$title}' berhasil dihapus dari Creator Studio.",
        ]);
    }
}

