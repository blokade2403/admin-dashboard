<?php

namespace App\Http\Controllers;

use App\Services\ErrorNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ErrorNotificationSettingsController extends Controller
{
    public function edit(): View
    {
        return view('master_backend.error_notification_settings.edit', [
            'enabled' => ErrorNotificationService::isEnabled(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        ErrorNotificationService::setEnabled((bool) $validated['enabled']);

        return redirect()->route('error-notification-settings.edit')
            ->with('success', 'Pengaturan notifikasi error berhasil diperbarui.');
    }
}
