<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /** Entrega un token personal. Se muestra una sola vez; en la base de datos solo se guarda su hash. */
    public function login(Request $request, AuditLogger $audit): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        // El mensaje no revela si el correo existe ni si la cuenta está inactiva.
        if (! Auth::guard('web')->once(['email' => $data['email'], 'password' => $data['password'], 'is_active' => true])) {
            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 401);
        }

        $user = Auth::guard('web')->user();
        $minutes = config('sanctum.expiration');
        $token = $user->createToken($data['device_name'] ?? 'api', expiresAt: now()->addMinutes($minutes));
        $audit->record('API_LOGIN', $user);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at->toIso8601String(),
            'user' => $this->profile($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->profile($request->user())]);
    }

    /** Anula solo el token con el que se hizo la llamada. */
    public function logout(Request $request, AuditLogger $audit): Response
    {
        $audit->record('API_LOGOUT', $request->user());
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function profile(User $user): array
    {
        $company = $user->currentCompany();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->slug,
            'company' => $company ? ['id' => $company->id, 'business_name' => $company->business_name] : null,
        ];
    }
}
