<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddToCollectionRequest;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserCollectionController extends Controller
{
    /**
     * Menampilkan daftar pengguna FlipPlay beserta jumlah koleksinya.
     */
    public function listUsers(): AnonymousResourceCollection
    {
        $users = User::query()->withCount('collection')->orderBy('id')->get();

        return UserResource::collection($users)
            ->additional([
                'message' => 'Daftar pengguna FlipPlay berhasil diambil.',
            ]);
    }

    /**
     * Menampilkan koleksi media pribadi yang dimiliki seorang pengguna.
     */
    public function index(User $user): UserResource
    {
        $user->load('collection')->loadCount('collection');

        return (new UserResource($user))
            ->additional([
                'message' => "Koleksi media milik {$user->name} berhasil diambil.",
            ]);
    }

    /**
     * Custom action: Menambahkan media ke koleksi pribadi pengguna.
     */
    public function store(AddToCollectionRequest $request, User $user): JsonResponse
    {
        $media = Media::findOrFail($request->validated('media_id'));

        if (!$media->available) {
            return response()->json([
                'message' => "Media '{$media->title}' saat ini belum tersedia untuk ditambahkan ke koleksi.",
            ], 422);
        }

        $alreadyInCollection = $user->collection()
            ->where('media_id', $media->id)
            ->exists();

        if ($alreadyInCollection) {
            return response()->json([
                'message' => "Media '{$media->title}' sudah ada di koleksi {$user->name}.",
            ], 409);
        }

        $user->collection()->attach($media->id);
        $user->load('collection')->loadCount('collection');

        return (new UserResource($user))
            ->additional([
                'message' => "Media '{$media->title}' berhasil ditambahkan ke koleksi {$user->name}.",
            ])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Custom action: Menghapus media dari koleksi pribadi pengguna.
     */
    public function destroy(User $user, Media $media): JsonResponse
    {
        $existsInCollection = $user->collection()
            ->where('media_id', $media->id)
            ->exists();

        if (!$existsInCollection) {
            return response()->json([
                'message' => "Media '{$media->title}' tidak ditemukan di koleksi {$user->name}.",
            ], 404);
        }

        $user->collection()->detach($media->id);
        $user->load('collection')->loadCount('collection');

        return response()->json([
            'message' => "Media '{$media->title}' berhasil dihapus dari koleksi {$user->name}.",
            'data' => new UserResource($user),
        ]);
    }
}

