<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangePasswordRequest;
use App\Http\Requests\Admin\LoginRequest;
use App\Http\Resources\Admin\AdminUserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        // Sessions exist only for first-party (stateful) browser requests.
        if (! $request->hasSession()) {
            return response()->json(['message' => 'A browser session is required.'], 419);
        }

        $guard = Auth::guard('web');

        // Same generic failure for unknown email, wrong password and non-admin
        // accounts so the response never reveals which accounts exist.
        if (! $guard->attempt($request->only('email', 'password')) || ! $guard->user()->isAdmin()) {
            $guard->logout();

            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        $request->session()->regenerate();

        return (new AdminUserResource($guard->user()))->response();
    }

    public function me(Request $request): AdminUserResource
    {
        return new AdminUserResource($request->user());
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $password = $request->validated('password');

        $request->user()->forceFill(['password' => $password])->save();
        // Re-binds this session to the new hash and ends every other session.
        Auth::guard('web')->logoutOtherDevices($password);
        $request->session()->regenerate();

        return response()->json(['message' => 'Your password has been changed.']);
    }
}
