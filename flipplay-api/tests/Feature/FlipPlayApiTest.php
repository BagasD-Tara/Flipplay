<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Database\Seeders\CreatorSeeder;
use Database\Seeders\FlipPlaySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FlipPlaySeeder::class);
        $this->seed(CreatorSeeder::class);
    }

    private function loginAndGetToken(string $email, string $password): string
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);

        $response->assertOk()->assertJsonStructure(['token']);

        // Reset guard state in-process so subsequent requests authenticate purely from the Bearer header
        auth('api')->forgetUser();

        return (string) $response->json('token');
    }

    public function test_register_assigns_default_user_role_even_if_role_is_provided(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Andi Wijaya',
            'email' => 'andi@flipplay.test',
            'password' => 'secret123',
            'role' => 'creator', // Harus diabaikan oleh sistem
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.name', 'Andi Wijaya')
            ->assertJsonPath('user.email', 'andi@flipplay.test')
            ->assertJsonPath('user.role', 'user');

        $this->assertDatabaseHas('users', [
            'email' => 'andi@flipplay.test',
            'role' => 'user',
        ]);

        // Skenario gagal: email duplikat
        $this->postJson('/api/auth/register', [
            'name' => 'Andi Duplikat',
            'email' => 'andi@flipplay.test',
            'password' => 'secret123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_returns_jwt_token_and_rejects_invalid_credentials(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'rina@flipplay.test',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('user.email', 'rina@flipplay.test')
            ->assertJsonPath('user.role', 'user')
            ->assertJsonPath('token_type', 'bearer')
            ->assertJsonStructure(['message', 'user', 'token', 'token_type', 'expires_in']);

        // Skenario gagal: password salah
        $this->postJson('/api/auth/login', [
            'email' => 'rina@flipplay.test',
            'password' => 'salah-password',
        ])->assertUnauthorized();
    }

    public function test_me_and_logout_invalidate_token_so_it_cannot_be_reused(): void
    {
        // Tanpa token harus ditolak 401
        $this->getJson('/api/auth/me')->assertUnauthorized();

        $token = $this->loginAndGetToken('rina@flipplay.test', 'password123');

        // Akses /api/auth/me dengan token valid
        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'rina@flipplay.test')
            ->assertJsonPath('user.role', 'user');

        // Logout membatalkan token (blacklist)
        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Successfully logged out.');

        // Reset in-memory user cache pada test process untuk mensimulasikan request HTTP terpisah
        auth('api')->forgetUser();

        // Token yang sudah di-logout tidak boleh bisa dipakai lagi
        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_creator_can_logout_and_logged_out_token_cannot_access_creator_studio(): void
    {
        $creatorToken = $this->loginAndGetToken('creator@flipplay.test', 'creator123');

        // Cek /api/auth/me dengan token creator valid
        $this->withToken($creatorToken)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'creator@flipplay.test')
            ->assertJsonPath('user.role', 'creator');

        // Creator logout
        $this->withToken($creatorToken)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Successfully logged out.');

        auth('api')->forgetUser();

        // Token creator yang sudah di-logout tidak boleh bisa dipakai lagi di Creator Studio maupun /api/auth/me
        $this->withToken($creatorToken)
            ->getJson('/api/creator-studio/media')
            ->assertUnauthorized();

        $this->withToken($creatorToken)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_public_routes_work_without_token_and_protected_routes_reject_unauthenticated(): void
    {
        // Public routes tetap dapat diakses tanpa token
        $this->getJson('/api/media')
            ->assertOk()
            ->assertJsonCount(6, 'data');

        $this->getJson('/api/media?title=Frieren')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', "Frieren: Beyond Journey's End");

        $media = Media::where('title', "Frieren: Beyond Journey's End")->firstOrFail();
        $this->getJson("/api/media/{$media->id}")
            ->assertOk()
            ->assertJsonPath('data.title', "Frieren: Beyond Journey's End")
            ->assertJsonPath('data.users_count', 1);

        $user = User::where('username', 'budi_santoso')->firstOrFail();

        // Seluruh protected route wajib menolak request tanpa token (401)
        $this->getJson('/api/users')->assertUnauthorized();
        $this->getJson("/api/users/{$user->id}/collection")->assertUnauthorized();
        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => $media->id])->assertUnauthorized();
        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}")->assertUnauthorized();
        $this->getJson('/api/creator-studio/media')->assertUnauthorized();
        $this->postJson('/api/creator-studio/media', [])->assertUnauthorized();
        $this->patchJson("/api/creator-studio/media/{$media->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/creator-studio/media/{$media->id}")->assertUnauthorized();
        $this->postJson('/api/media', [])->assertUnauthorized();
    }

    public function test_role_user_is_forbidden_from_accessing_all_creator_studio_endpoints(): void
    {
        $media = Media::firstOrFail();
        $userToken = $this->loginAndGetToken('rina@flipplay.test', 'password123');

        // Seluruh endpoint Creator Studio wajib menolak role user dengan 403 Forbidden
        $this->withToken($userToken)->getJson('/api/creator-studio/media')->assertForbidden();
        $this->withToken($userToken)->getJson("/api/creator-studio/media/{$media->id}")->assertForbidden();
        $this->withToken($userToken)->postJson('/api/creator-studio/media', ['title' => 'Blocked'])->assertForbidden();
        $this->withToken($userToken)->patchJson("/api/creator-studio/media/{$media->id}", ['rating' => 9.5])->assertForbidden();
        $this->withToken($userToken)->deleteJson("/api/creator-studio/media/{$media->id}")->assertForbidden();
        $this->withToken($userToken)->postJson("/api/creator-studio/media/{$media->id}/thumbnail", [])->assertForbidden();

        // Endpoint mutasi /api/media juga ditolak untuk role user
        $this->withToken($userToken)->postJson('/api/media', ['title' => 'Blocked'])->assertForbidden();
        $this->withToken($userToken)->patchJson("/api/media/{$media->id}", ['rating' => 9.5])->assertForbidden();
        $this->withToken($userToken)->deleteJson("/api/media/{$media->id}")->assertForbidden();
    }

    public function test_creator_can_perform_crud_and_upload_validated_thumbnails_in_creator_studio(): void
    {
        Storage::fake('public');

        $creatorToken = $this->loginAndGetToken('creator@flipplay.test', 'creator123');

        // 1. List konten di Creator Studio
        $this->withToken($creatorToken)
            ->getJson('/api/creator-studio/media')
            ->assertOk()
            ->assertJsonCount(6, 'data');

        // 2. Skenario gagal upload: tipe file bukan gambar (PDF)
        $invalidFile = UploadedFile::fake()->create('script.pdf', 100, 'application/pdf');
        $this->withToken($creatorToken)
            ->post('/api/creator-studio/media', [
                'title' => 'Invalid File Anime',
                'media_type' => 'Streaming Video',
                'category' => 'Anime',
                'genre' => 'Action',
                'release_year' => 2024,
                'rating' => 8.5,
                'synopsis' => 'Pengujian tipe file tidak valid.',
                'thumbnail' => $invalidFile,
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['thumbnail']);

        // 3. Skenario gagal upload: ukuran file melebihi batas 2 MB (2048 KB)
        $oversizedImage = UploadedFile::fake()->image('oversized.jpg')->size(3000);
        $this->withToken($creatorToken)
            ->post('/api/creator-studio/media', [
                'title' => 'Oversized Image Anime',
                'media_type' => 'Streaming Video',
                'category' => 'Anime',
                'genre' => 'Action',
                'release_year' => 2024,
                'rating' => 8.5,
                'synopsis' => 'Pengujian ukuran file terlalu besar.',
                'thumbnail' => $oversizedImage,
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['thumbnail']);

        // 4. Create konten + upload thumbnail valid (happy path)
        $thumbnail = UploadedFile::fake()->image('aot-cover.jpg', 640, 360);
        $createResponse = $this->withToken($creatorToken)
            ->post('/api/creator-studio/media', [
                'title' => 'Attack on Titan',
                'media_type' => 'Streaming Video',
                'category' => 'Anime',
                'genre' => 'Action, Dark Fantasy',
                'release_year' => 2013,
                'rating' => 9.1,
                'synopsis' => 'Umat manusia bertahan di balik tembok raksasa dari serangan Titan.',
                'available' => 'true',
                'total_episodes' => 89,
                'duration_minutes' => 24,
                'studio' => 'WIT Studio / MAPPA',
                'thumbnail' => $thumbnail,
            ], ['Accept' => 'application/json']);

        $createResponse->assertCreated()
            ->assertJsonPath('data.title', 'Attack on Titan')
            ->assertJsonPath('data.creator.email', 'creator@flipplay.test');

        $createdId = $createResponse->json('data.id');
        $firstThumbPath = $createResponse->json('data.thumbnail_path');
        $firstThumbUrl = $createResponse->json('data.thumbnail_url');

        $this->assertNotNull($firstThumbPath);
        $this->assertStringContainsString('/storage/thumbnails/', (string) $firstThumbUrl);
        Storage::disk('public')->assertExists($firstThumbPath);

        // 5. Skenario gagal: judul duplikat
        $this->withToken($creatorToken)
            ->postJson('/api/creator-studio/media', [
                'title' => 'Attack on Titan',
                'media_type' => 'Streaming Video',
                'category' => 'Anime',
                'genre' => 'Action',
                'release_year' => 2013,
                'rating' => 9.1,
                'synopsis' => 'Duplikat.',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);

        // 6. Detail konten di Creator Studio
        $this->withToken($creatorToken)
            ->getJson("/api/creator-studio/media/{$createdId}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Attack on Titan')
            ->assertJsonPath('data.thumbnail_path', $firstThumbPath);

        // 7. Update teks konten (PATCH JSON)
        $this->withToken($creatorToken)
            ->patchJson("/api/creator-studio/media/{$createdId}", [
                'rating' => 9.5,
                'total_episodes' => 94,
            ])->assertOk()
            ->assertJsonPath('data.rating', 9.5)
            ->assertJsonPath('data.total_episodes', 94);

        // 7b. Update konten sekaligus ganti thumbnail via POST + _method=PATCH (multipart/form-data)
        $patchedThumb = UploadedFile::fake()->image('aot-patched.webp', 640, 360);
        $patchUploadResponse = $this->withToken($creatorToken)
            ->post("/api/creator-studio/media/{$createdId}", [
                '_method' => 'PATCH',
                'rating' => 9.6,
                'thumbnail' => $patchedThumb,
            ], ['Accept' => 'application/json']);

        $patchUploadResponse->assertOk()
            ->assertJsonPath('data.rating', 9.6);
        $patchedThumbPath = $patchUploadResponse->json('data.thumbnail_path');
        $this->assertNotSame($firstThumbPath, $patchedThumbPath);
        Storage::disk('public')->assertMissing($firstThumbPath);
        Storage::disk('public')->assertExists($patchedThumbPath);

        // 8. Ganti thumbnail lewat endpoint upload thumbnail khusus
        $secondThumbnail = UploadedFile::fake()->image('aot-final.png', 800, 450);
        $uploadResponse = $this->withToken($creatorToken)
            ->post("/api/creator-studio/media/{$createdId}/thumbnail", [
                'thumbnail' => $secondThumbnail,
            ], ['Accept' => 'application/json']);

        $uploadResponse->assertOk();
        $secondThumbPath = $uploadResponse->json('data.thumbnail_path');

        $this->assertNotSame($patchedThumbPath, $secondThumbPath);
        Storage::disk('public')->assertMissing($patchedThumbPath);
        Storage::disk('public')->assertExists($secondThumbPath);

        // 9. Delete konten (menghapus record & file di disk public)
        $this->withToken($creatorToken)
            ->deleteJson("/api/creator-studio/media/{$createdId}")
            ->assertOk();

        $this->assertDatabaseMissing('media', ['id' => $createdId]);
        Storage::disk('public')->assertMissing($secondThumbPath);
    }

    public function test_authenticated_user_collection_custom_actions_happy_and_error_paths(): void
    {
        $user = User::where('username', 'budi_santoso')->firstOrFail();
        $chainsawMan = Media::where('title', 'Chainsaw Man')->firstOrFail();
        $upcoming = Media::where('available', false)->firstOrFail();

        $token = $this->loginAndGetToken('budi@flipplay.test', 'password123');

        // Lihat koleksi user
        $this->withToken($token)
            ->getJson("/api/users/{$user->id}/collection")
            ->assertOk()
            ->assertJsonPath('data.username', 'budi_santoso')
            ->assertJsonCount(1, 'data.collection');

        // Tambah media ke koleksi (happy path)
        $this->withToken($token)
            ->postJson("/api/users/{$user->id}/collection", [
                'media_id' => $chainsawMan->id,
            ])
            ->assertCreated()
            ->assertJsonCount(2, 'data.collection');

        // Skenario gagal: tambah media yang sama dua kali ke koleksi yang sama
        $this->withToken($token)
            ->postJson("/api/users/{$user->id}/collection", [
                'media_id' => $chainsawMan->id,
            ])
            ->assertStatus(409);

        // Skenario gagal: tambah media yang belum tersedia
        $this->withToken($token)
            ->postJson("/api/users/{$user->id}/collection", [
                'media_id' => $upcoming->id,
            ])
            ->assertUnprocessable();

        // Hapus media dari koleksi (happy path)
        $this->withToken($token)
            ->deleteJson("/api/users/{$user->id}/collection/{$chainsawMan->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.collection');

        // Skenario gagal: hapus media yang tidak ada di koleksi
        $this->withToken($token)
            ->deleteJson("/api/users/{$user->id}/collection/{$chainsawMan->id}")
            ->assertNotFound();
    }
}
