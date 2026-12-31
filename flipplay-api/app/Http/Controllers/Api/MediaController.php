<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    /**
     * Menampilkan daftar seluruh media di FlipPlay, dengan filter opsional berdasarkan judul/kategori/ketersediaan.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Media::query()->withCount('users');

        $titleFilter = $request->query('title', $request->query('search'));
        if (is_string($titleFilter) && trim($titleFilter) !== '') {
            $keyword = '%'.trim($titleFilter).'%';
            $query->where('title', 'like', $keyword);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        if ($request->has('available')) {
            $query->where('available', filter_var($request->query('available'), FILTER_VALIDATE_BOOLEAN));
        }

        return MediaResource::collection($query->orderBy('id')->get())
            ->additional([
                'message' => 'Daftar media FlipPlay berhasil diambil.',
            ]);
    }

    /**
     * Menambahkan media baru ke dalam sistem (beserta upload thumbnail opsional ke disk public).
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = $request->safe()->except(['thumbnail']);
        if (auth('api')->check()) {
            $data['creator_id'] = auth('api')->id();
        }

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media = Media::create($data);

        return (new MediaResource($media))
            ->additional([
                'message' => 'Media berhasil ditambahkan ke katalog FlipPlay.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Menampilkan detail satu media beserta pengguna yang menyimpannya ke koleksi.
     */
    public function show(Media $media): MediaResource
    {
        $media->load(['creator', 'users'])->loadCount('users');

        return (new MediaResource($media))
            ->additional([
                'message' => 'Detail media berhasil diambil.',
            ]);
    }

    /**
     * Memperbarui data media yang sudah ada (mendukung update thumbnail).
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

        return (new MediaResource($media->fresh()))
            ->additional([
                'message' => 'Data media berhasil diperbarui.',
            ]);
    }

    /**
     * Menghapus media dari katalog FlipPlay beserta file thumbnail jika ada.
     */
    public function destroy(Media $media): JsonResponse
    {
        $title = $media->title;

        if ($media->thumbnail_path) {
            Storage::disk('public')->delete($media->thumbnail_path);
        }

        $media->delete();

        return response()->json([
            'message' => "Media '{$title}' berhasil dihapus dari katalog.",
        ]);
    }
}
