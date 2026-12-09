<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $passwordHash = AppSetting::query()
            ->where('setting_key', 'admin_password_hash')
            ->value('setting_value');

        if (! $passwordHash || ! Hash::check((string) $request->input('password', ''), $passwordHash)) {
            return response()->json(['error' => 'Password tidak valid.'], 401);
        }

        $request->session()->regenerate();
        $request->session()->put('admin_logged_in', true);

        return response()->json(['authenticated' => true, 'csrfToken' => csrf_token()]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['loggedOut' => true]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $current = (string) $request->input('currentPassword', '');
        $newPassword = (string) $request->input('newPassword', '');
        $confirm = (string) $request->input('confirmPassword', '');
        $storedHash = AppSetting::query()
            ->where('setting_key', 'admin_password_hash')
            ->value('setting_value');

        if (! $storedHash || ! Hash::check($current, $storedHash)) {
            return response()->json(['error' => 'Password saat ini tidak valid.'], 400);
        }
        if ($newPassword !== $confirm) {
            return response()->json(['error' => 'Password baru dan konfirmasi tidak cocok.'], 400);
        }
        if (strlen($newPassword) < 6) {
            return response()->json(['error' => 'Password baru minimal 6 karakter.'], 400);
        }

        AppSetting::query()->updateOrCreate(
            ['setting_key' => 'admin_password_hash'],
            ['setting_value' => Hash::make($newPassword)]
        );

        return response()->json(['message' => 'Password berhasil diubah.']);
    }
}
