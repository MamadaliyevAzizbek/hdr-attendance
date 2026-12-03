<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', [
            'user' => Auth::user(),
            'appSettings' => AppSetting::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'string', Password::defaults()],
            'geofence_enabled' => ['nullable', 'boolean'],
            'geofence_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'geofence_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'geofence_radius_meters' => ['required', 'integer', 'min:10', 'max:50000'],
        ], [
            'login.required' => 'Login majburiy.',
            'login.unique' => 'Bu login band.',
            'geofence_radius_meters.required' => 'Radius majburiy.',
            'geofence_radius_meters.min' => 'Radius kamida 10 metr bo‘lishi kerak.',
            'geofence_radius_meters.max' => 'Radius 50 000 metrdan oshmasin.',
            'geofence_latitude.numeric' => 'Kenglik noto‘g‘ri.',
            'geofence_longitude.numeric' => 'Uzunlik noto‘g‘ri.',
        ]);

        $enabled = $request->boolean('geofence_enabled');
        $lat = $validated['geofence_latitude'] ?? null;
        $lng = $validated['geofence_longitude'] ?? null;

        if ($enabled && ($lat === null || $lng === null)) {
            return back()
                ->withInput()
                ->withErrors(['geofence_latitude' => 'Cheklovni yoqish uchun xaritada joylashuvni belgilang yoki GPS tugmasini bosing.']);
        }

        $user->email = $validated['login'];
        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }
        $user->save();

        $settings = AppSetting::current();
        $settings->geofence_enabled = $enabled;
        $settings->geofence_latitude = $lat;
        $settings->geofence_longitude = $lng;
        $settings->geofence_radius_meters = (int) $validated['geofence_radius_meters'];
        $settings->save();

        return redirect()
            ->route('settings.edit')
            ->with('success', 'Sozlamalar saqlandi'
                .($enabled ? ' (lokatsiya cheklovi yoqilgan).' : '.'));
    }
}
