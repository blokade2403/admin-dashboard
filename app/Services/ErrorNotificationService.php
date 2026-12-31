<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ErrorNotificationService
{
    private const SETTING_KEY = 'error_notification_enabled';

    public static function isEnabled(): bool
    {
        try {
            if (! Schema::hasTable('app_settings')) {
                return true;
            }

            $value = DB::table('app_settings')->where('key', self::SETTING_KEY)->value('value');

            return $value === null || filter_var($value, FILTER_VALIDATE_BOOLEAN);
        } catch (Throwable) {
            return true;
        }
    }

    public static function setEnabled(bool $enabled): void
    {
        DB::table('app_settings')->updateOrInsert(
            ['key' => self::SETTING_KEY],
            ['value' => $enabled ? '1' : '0', 'updated_at' => now(), 'created_at' => now()],
        );
    }

    public function response(Request $request, Throwable $exception, int $status): Response
    {
        $status = $status >= 400 && $status <= 599 ? $status : 500;
        $reference = 'ERR-' . now()->format('Ymd') . '-' . Str::upper(Str::random(8));
        $notification = $this->notificationFor($status, $exception);

        Log::log($status >= 500 ? 'error' : 'notice', 'User-facing error notification rendered.', [
            'reference' => $reference,
            'status' => $status,
            'exception' => $exception::class,
            'path' => '/' . ltrim($request->path(), '/'),
            'user_id' => $request->user()?->getAuthIdentifier(),
        ]);

        return response()->view('errors.notification', [
            ...$notification,
            'statusCode' => $status,
            'reference' => $reference,
            'occurredAt' => now(),
            'homeUrl' => $request->user() ? route('dashboard') : url('/login'),
        ], $status);
    }

    private function notificationFor(int $status, Throwable $exception): array
    {
        if ($status === 403 && str_contains($exception->getMessage(), 'Pada fase perubahan')) {
            return [
                'title' => 'Periode RKBU terbatas',
                'message' => 'Tahun anggaran saat ini sudah memasuki Fase Perubahan. Penambahan atau perubahan RKBU pada fase ini hanya dapat dilakukan oleh Administrator. Silakan hubungi Administrator.',
                'icon' => 'shield',
            ];
        }

        return match ($status) {
            403 => [
                'title' => 'Akses belum tersedia',
                'message' => 'Akun Anda belum memiliki akses untuk membuka halaman ini. Jika Anda merasa seharusnya dapat mengaksesnya, hubungi administrator.',
                'icon' => 'shield',
            ],
            404 => [
                'title' => 'Halaman tidak ditemukan',
                'message' => 'Tautan mungkin sudah berubah atau halaman yang Anda cari tidak tersedia.',
                'icon' => 'search',
            ],
            419 => [
                'title' => 'Sesi telah berakhir',
                'message' => 'Sesi Anda berakhir demi keamanan. Muat ulang halaman, lalu masuk kembali bila diminta.',
                'icon' => 'clock',
            ],
            429 => [
                'title' => 'Terlalu banyak permintaan',
                'message' => 'Permintaan sedang dibatasi. Tunggu sebentar, lalu coba kembali.',
                'icon' => 'clock',
            ],
            default => [
                'title' => 'Terjadi kendala pada aplikasi',
                'message' => 'Permintaan Anda belum dapat diselesaikan. Coba kembali beberapa saat lagi. Jika kendala berlanjut, sampaikan kode referensi di bawah kepada administrator.',
                'icon' => 'activity',
            ],
        };
    }
}
