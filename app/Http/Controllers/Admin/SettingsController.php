<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Moderation\Actions\UpdateSettings;
use App\Domain\Shared\Settings\Settings;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SettingsController extends Controller
{
    public function edit(Settings $settings): View
    {
        $groups = [];

        foreach (Settings::DEFINITIONS as $key => $definition) {
            $groups[$definition['group']][] = $definition + ['key' => $key, 'value' => $settings->int($key)];
        }

        return view('admin.settings', ['groups' => $groups]);
    }

    public function update(Request $request, UpdateSettings $update): RedirectResponse
    {
        $rules = [];

        foreach (Settings::DEFINITIONS as $key => $definition) {
            $rules[str_replace('.', '_', $key)] = ['required', 'integer', 'min:'.$definition['min'], 'max:'.$definition['max']];
        }

        $validated = $request->validate($rules);

        $values = [];

        foreach (array_keys(Settings::DEFINITIONS) as $key) {
            $values[$key] = (int) $validated[str_replace('.', '_', $key)];
        }

        $update($request->user(), $values);

        return back()->with('status', 'Settings saved.');
    }
}
