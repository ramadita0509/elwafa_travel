<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Token authentication for the mobile app. Each device gets its own Sanctum token.
 */
class AuthController extends Controller
{
    public function register(Request $request, CreateNewUser $createNewUser): JsonResponse
    {
        $user = $createNewUser->create($request->only(['name', 'email', 'phone', 'password', 'password_confirmation']));

        event(new Registered($user));

        return response()->json([
            'message' => 'Akun berhasil dibuat. Silakan verifikasi email Anda sebelum masuk.',
            'user' => UserResource::make($user),
        ], Response::HTTP_CREATED);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $customer = Customer::where('email', $request->validated('email'))->first();

        if ($customer === null) {
            $admin = User::where('email', $request->validated('email'))->first();

            if ($admin !== null && Hash::check($request->validated('password'), $admin->password)) {
                throw ValidationException::withMessages(['email' => 'Akun admin hanya bisa masuk melalui panel admin.']);
            }

            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        if (! Hash::check($request->validated('password'), $customer->password)) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        if (! $customer->hasVerifiedEmail()) {
            throw ValidationException::withMessages([
                'email' => 'Email Anda belum diverifikasi. Silakan buka tautan verifikasi di email Anda sebelum masuk.',
            ]);
        }

        if ($customer->two_factor_confirmed_at !== null) {
            throw ValidationException::withMessages(['email' => 'Akun dengan verifikasi dua langkah belum bisa masuk lewat aplikasi. Silakan masuk lewat website.']);
        }

        return $this->tokenResponse($customer, $request->validated('device_name'));
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return UserResource::make($request->user());
    }

    /**
     * Send the verification link again. Booking stays locked until the customer opens it.
     */
    public function resendVerificationEmail(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email Anda sudah terverifikasi.']);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Link verifikasi baru sudah dikirim ke email Anda.'], Response::HTTP_ACCEPTED);
    }

    private function tokenResponse(Customer $user, string $deviceName, int $status = Response::HTTP_OK): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken($deviceName)->plainTextToken,
            'user' => UserResource::make($user),
        ], $status);
    }
}
