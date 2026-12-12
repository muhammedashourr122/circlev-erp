<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShopSettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('shop/settings', [
            'settings' => Settings::all(),
            'limits' => config('shop.label_limits'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        [$wMin, $wMax] = config('shop.label_limits.width_mm');
        [$hMin, $hMax] = config('shop.label_limits.height_mm');

        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:100'],
            'label_width_mm' => ['required', 'integer', "between:$wMin,$wMax"],
            'label_height_mm' => ['required', 'integer', "between:$hMin,$hMax"],
        ]);

        $before = Settings::all();
        foreach ($data as $key => $value) {
            Settings::set($key, $value);
        }

        Audit::record('settings.updated', ['type' => 'Settings', 'id' => 'shop'], array_intersect_key($before, $data), $data);

        return back()->with('status', 'اتحفظت');
    }
}
