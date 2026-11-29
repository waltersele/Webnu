<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\PlatformSetting;
use App\Services\Platform\MeasurementSettingsService;
use App\Services\Platform\PlatformSettingsFormHandler;
use App\Services\Platform\PlatformSettingsService;
use Illuminate\Http\Request;

class PlatformSettingsController extends Controller
{
    public function edit(PlatformSettingsService $settings)
    {
        $this->authorize('platform.access');

        $brandAssets = [];
        foreach (self::brandAssetKeys() as $key => $meta) {
            $brandAssets[$key] = array_merge($meta, [
                'url' => PlatformSetting::brandUrl($key),
                'has_custom' => PlatformSetting::getValue('brand_' . $key . '_path') !== null,
            ]);
        }

        return view('admin.platform.settings', [
            'geminiConfigured' => $settings->hasGeminiApiKey(),
            'geminiKeyHint' => $settings->geminiApiKeyHint(),
            'geminiModel' => $settings->geminiModel(),
            'recommendedModels' => config('menu_scan.recommended_models', []),
            'mail' => $settings->mailSettingsForForm(),
            'contact' => $settings->contactSettingsForForm(),
            'integrations' => $settings->integrationsSettingsForForm(),
            'measurement' => app(MeasurementSettingsService::class)->settingsForForm(),
            'brandAssets' => $brandAssets,
        ]);
    }

    /**
     * @return array<string, array{label: string, recommended_size: string, accept: string}>
     */
    public static function brandAssetKeys(): array
    {
        return PlatformSettingsFormHandler::brandAssetKeys();
    }

    public function uploadBrandAsset(Request $request, string $key, PlatformSettingsFormHandler $handler)
    {
        $this->authorize('platform.access');

        if (! array_key_exists($key, self::brandAssetKeys())) {
            abort(404);
        }

        $request->validate([
            'file' => 'required|file|mimes:png,jpg,jpeg,svg,webp,ico|max:1024',
        ]);

        $handler->storeBrandAsset($key, $request->file('file'));

        return redirect()
            ->route('admin.platform.settings')
            ->with('flash', 'Recurso de marca «' . self::brandAssetKeys()[$key]['label'] . '» actualizado.');
    }

    public function deleteBrandAsset(string $key, PlatformSettingsFormHandler $handler)
    {
        $this->authorize('platform.access');

        if (! array_key_exists($key, self::brandAssetKeys())) {
            abort(404);
        }

        $handler->deleteBrandAsset($key);

        return redirect()
            ->route('admin.platform.settings')
            ->with('flash', 'Recurso de marca restablecido al valor por defecto.');
    }

    public function update(Request $request, PlatformSettingsFormHandler $handler)
    {
        $this->authorize('platform.access');

        $request->validate(PlatformSettingsFormHandler::rules());
        $handler->save($request->all());

        return redirect()
            ->route('admin.platform.settings')
            ->with('flash', 'Configuración de plataforma guardada.');
    }

    public function testGemini(Request $request, PlatformSettingsFormHandler $handler)
    {
        $this->authorize('platform.access');

        $result = $handler->testGemini($request->get('gemini_api_key'), $request->get('gemini_model'));

        return redirect()
            ->route('admin.platform.settings')
            ->with($result['ok'] ? 'flash' : 'flash_warning', $result['message']);
    }

    public function testMail(Request $request, PlatformSettingsFormHandler $handler)
    {
        $this->authorize('platform.access');

        $data = $request->validate(array_merge(
            ['test_email' => 'required|email|max:255'],
            array_intersect_key(PlatformSettingsFormHandler::rules(), array_flip(PlatformSettingsFormHandler::MAIL_KEYS))
        ));

        $result = $handler->testMail($data['test_email'], $request->only(PlatformSettingsFormHandler::MAIL_KEYS));

        return redirect()
            ->route('admin.platform.settings')
            ->with($result['ok'] ? 'flash' : 'flash_warning', $result['message']);
    }

    public function testStripe(Request $request, PlatformSettingsFormHandler $handler)
    {
        $this->authorize('platform.access');

        $result = $handler->testStripe($request->get('stripe_key'), $request->get('stripe_secret'));

        return redirect()
            ->route('admin.platform.settings')
            ->with($result['ok'] ? 'flash' : 'flash_warning', $result['message']);
    }
}
