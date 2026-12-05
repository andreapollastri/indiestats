<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\GeoIpSettingsUpdateRequest;
use App\Models\AppSetting;
use App\Services\AsnLookupService;
use App\Services\DbIpAsnDatabaseUpdater;
use App\Services\GeoIpDatabaseUpdater;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Settings → Geolocation: the GeoLite2 country database and the DB-IP ASN database. Administrators only.
 */
class GeoIpSettingsController extends Controller
{
    public function edit(): Response
    {
        $settings = AppSetting::instance();
        $env = config('services.geoip.maxmind_license_key');

        return Inertia::render('settings/geoip', [
            'geoip' => [
                'license_configured' => $settings->geoip_maxmind_license_key !== null,
                'license_from_environment' => is_string($env) && $env !== '',
                'database_exists' => is_readable($this->countryDatabasePath()),
                'database_updated_at' => $settings->geoip_database_updated_at?->toIso8601String(),
            ],
            'asn' => [
                'database_exists' => is_readable(storage_path('app/geoip/'.AsnLookupService::DATABASE_FILENAME)),
                'database_updated_at' => $settings->dbip_asn_database_updated_at?->toIso8601String(),
            ],
        ]);
    }

    public function update(GeoIpSettingsUpdateRequest $request): RedirectResponse
    {
        $settings = AppSetting::instance();

        if ($request->boolean('clear_geoip_license_key')) {
            $settings->geoip_maxmind_license_key = null;
            $settings->save();
            Audit::action('settings.geoip-license-removed');

            return back()->with('success', __('GeoIP license key removed.'));
        }

        $key = $request->validated('geoip_maxmind_license_key');
        if (is_string($key) && $key !== '') {
            $settings->geoip_maxmind_license_key = $key;
            $settings->save();
            Audit::action('settings.geoip-license-saved');

            return back()->with('success', __('GeoIP license key saved.'));
        }

        return back();
    }

    public function download(GeoIpDatabaseUpdater $updater): RedirectResponse
    {
        $key = $this->resolveLicenseKey();
        if ($key === null || $key === '') {
            return back()->with('error', __('No GeoIP license key is configured. Save a key above or set GEOIP_MAXMIND_LICENSE_KEY in .env.'));
        }

        try {
            $updater->download($key);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', __('GeoIP download failed: :message', ['message' => $e->getMessage()]));
        }

        Audit::action('settings.geoip-database-downloaded');

        return back()->with('success', __('GeoIP database updated successfully.'));
    }

    public function downloadAsn(DbIpAsnDatabaseUpdater $updater): RedirectResponse
    {
        try {
            $updater->download();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', __('DB-IP ASN download failed: :message', ['message' => $e->getMessage()]));
        }

        Audit::action('settings.asn-database-downloaded');

        return back()->with('success', __('DB-IP ASN database updated successfully.'));
    }

    private function countryDatabasePath(): string
    {
        $configured = config('services.geoip.database');

        return is_string($configured) && $configured !== '' ? $configured : storage_path('app/geoip/GeoLite2-Country.mmdb');
    }

    private function resolveLicenseKey(): ?string
    {
        $env = config('services.geoip.maxmind_license_key');
        if (is_string($env) && $env !== '') {
            return $env;
        }

        return AppSetting::instance()->geoip_maxmind_license_key;
    }
}
