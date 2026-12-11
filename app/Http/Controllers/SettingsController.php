<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return $this->json($this->publicSettings());
    }

    public function saveDisplay(Request $request): JsonResponse
    {
        $institution = trim((string) $request->input('instansiNama', ''));
        $runningText = trim((string) $request->input('runningText', ''));
        if ($institution === '' || mb_strlen($institution) > 180) {
            return $this->json(['error' => 'Nama instansi wajib diisi dan maksimal 180 karakter.'], 400);
        }
        if (mb_strlen($runningText) > 1000) {
            return $this->json(['error' => 'Running text maksimal 1.000 karakter.'], 400);
        }

        DB::transaction(function () use ($institution, $runningText): void {
            $this->setSetting('instansi_name', $institution);
            $this->setSetting('running_text', $runningText);
        });

        return $this->json(['settings' => $this->publicSettings()]);
    }

    public function saveSlides(Request $request): JsonResponse
    {
        $slides = $request->input('slides');
        if (! is_array($slides) || count($slides) > 20) {
            return $this->json(['error' => 'Daftar slide tidak valid atau melebihi 20 gambar.'], 400);
        }

        $cleanSlides = [];
        foreach ($slides as $slide) {
            $src = trim((string) (is_array($slide) ? ($slide['src'] ?? '') : ''));
            if (! $this->validImageSource($src)) {
                return $this->json(['error' => 'Slide harus memakai URL HTTP(S) atau file gambar lokal.'], 400);
            }
            $cleanSlides[] = ['src' => $src];
        }

        $this->setSetting('slides', json_encode($cleanSlides, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $this->json(['settings' => $this->publicSettings()]);
    }

    public function uploadImage(Request $request): JsonResponse
    {
        if (! $request->hasFile('image')) {
            return $this->json(['error' => 'Pilih file gambar terlebih dahulu.'], 400);
        }

        $file = $request->file('image');
        if (! $file instanceof UploadedFile || ! $file->isValid() || $file->getSize() > 5 * 1024 * 1024) {
            return $this->json(['error' => 'Upload gambar gagal atau ukuran file melebihi 5 MB.'], 400);
        }

        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        $mime = $file->getMimeType();
        if (! is_string($mime) || ! isset($extensions[$mime])) {
            return $this->json(['error' => 'Format gambar harus JPG, PNG, WEBP, atau GIF.'], 400);
        }

        $filename = bin2hex(random_bytes(16)).'.'.$extensions[$mime];
        $storedPath = $file->storeAs('uploads', $filename, 'public');
        if ($storedPath === false) {
            return $this->json(['error' => 'Gambar gagal disimpan di server.'], 500);
        }

        $path = Storage::disk('public')->url($storedPath);
        if ($request->input('type') === 'logo') {
            $this->setSetting('logo_path', $path);
        } else {
            $settings = $this->publicSettings();
            $settings['slides'][] = ['src' => $path];
            $this->setSetting('slides', json_encode($settings['slides'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        return $this->json(['settings' => $this->publicSettings()]);
    }

    private function publicSettings(): array
    {
        $slidesValue = $this->setting('slides');
        $slides = $slidesValue === null
            ? config('antrian.slides')
            : json_decode($slidesValue, true);

        if (is_array($slides)) {
            foreach ($slides as &$slide) {
                if (is_array($slide) && isset($slide['src'])) {
                    $slide['src'] = $this->normalizePath((string) $slide['src']);
                }
            }
            unset($slide);
        }

        return [
            'instansiNama' => $this->setting('instansi_name') ?? config('antrian.institution'),
            'runningText' => $this->setting('running_text') ?? config('antrian.running_text'),
            'logoPath' => $this->normalizePath($this->setting('logo_path') ?? config('antrian.logo_path')),
            'slides' => is_array($slides) ? $slides : [],
        ];
    }

    private function validImageSource(string $src): bool
    {
        if ($src === '' || mb_strlen($src) > 2048) {
            return false;
        }

        $scheme = strtolower((string) parse_url($src, PHP_URL_SCHEME));
        if (filter_var($src, FILTER_VALIDATE_URL) !== false) {
            return in_array($scheme, ['http', 'https'], true);
        }

        return preg_match('~^(?:\.\./)?/?(?:assets|uploads|storage)/[A-Za-z0-9._/-]+\.(?:png|jpe?g|webp|gif)$~i', $src) === 1;
    }

    private function normalizePath(string $path): string
    {
        if (str_starts_with($path, '../assets/')) {
            return substr($path, 3);
        }
        if (str_starts_with($path, '../uploads/')) {
            return '/storage/'.substr($path, 3);
        }
        if (str_starts_with($path, 'uploads/')) {
            return '/storage/'.$path;
        }
        if (str_starts_with($path, '/uploads/')) {
            return '/storage'.$path;
        }
        if (str_starts_with($path, '/storage/')) {
            return $path;
        }

        $urlPath = (string) parse_url($path, PHP_URL_PATH);
        if (str_starts_with($urlPath, '/storage/') || str_starts_with($urlPath, '/uploads/')) {
            $normalizedPath = str_starts_with($urlPath, '/uploads/')
                ? '/storage'.$urlPath
                : $urlPath;
            $scheme = strtolower((string) parse_url($path, PHP_URL_SCHEME));
            if (in_array($scheme, ['http', 'https'], true)) {
                return $normalizedPath;
            }
        }

        return $path;
    }

    private function setting(string $key): ?string
    {
        return AppSetting::query()->where('setting_key', $key)->value('setting_value');
    }

    private function setSetting(string $key, string $value): void
    {
        AppSetting::query()->updateOrCreate(
            ['setting_key' => $key],
            ['setting_value' => $value]
        );
    }

    private function json(array $data): JsonResponse
    {
        return response()->json($data)->header('Cache-Control', 'no-store');
    }
}
