<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Mendaftarkan pengguna baru dengan role default 'user'.
     * Role tidak pernah dibaca dari request.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $username = $validated['username'] ?? $this->generateUniqueUsername($validated['name'], $validated['email']);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $username,
            'email' => $validated['email'],
            'password' => $validated['password'],
            'subscription_plan' => $validated['subscription_plan'] ?? 'Free',
        ]);

        // Refresh agar nilai default kolom 'role' ('user') dari database ikut terbaca.
        $user->refresh();

        return response()->json([
            'message' => 'User registered successfully.',
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * Memverifikasi kredensial dan mengembalikan token JWT.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');

        $token = auth('api')->attempt($credentials);

        if (! $token) {
            return response()->json([
                'message' => 'Invalid email or password.',
            ], 401);
        }

        return response()->json([
            'message' => 'Login successfully.',
            'user' => new UserResource(auth('api')->user()),
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ], 200);
    }

    /**
     * Menampilkan profil pengguna yang sedang terautentikasi.
     */
    public function me(): JsonResponse
    {
        return response()->json([
            'message' => 'Profil pengguna berhasil diambil.',
            'user' => new UserResource(auth('api')->user()),
        ], 200);
    }

    /**
     * Mengakhiri sesi dan memasukkan token JWT ke blacklist sehingga tidak bisa dipakai lagi.
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json([
            'message' => 'Successfully logged out.',
        ], 200);
    }

    /**
     * Membuat username unik secara otomatis apabila client tidak mengirimkan field username.
     */
    private function generateUniqueUsername(string $name, string $email): string
    {
        $base = Str::slug($name, '_');
        if ($base === '') {
            $base = Str::slug(Str::before($email, '@'), '_');
        }
        if ($base === '') {
            $base = 'user';
        }

        $candidate = $base;
        $counter = 1;
        while (User::where('username', $candidate)->exists()) {
            $candidate = $base.'_'.$counter;
            $counter++;
        }

        return $candidate;
    }
}

