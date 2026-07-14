<?php

namespace App\cms\configuration\Controllers;

use App\cms\configuration\Models\CompanySetting;
use App\cms\configuration\Requests\CompanySettingRequest;
use App\Http\Controllers\Controller;

class ConfigurationController extends Controller
{
    public function edit()
    {
        abort_unless($this->canManageSettings(), 403);

        return view('cms.configuration.edit', ['settings' => CompanySetting::current()]);
    }

    public function update(CompanySettingRequest $request)
    {
        $settings = CompanySetting::current();
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('company', 'public');
        }

        unset($data['logo']);
        $settings->update($data);

        return back()->with('success', 'Company settings updated.');
    }

    private function canManageSettings(): bool
    {
        $user = auth()->user();

        return (bool) ($user && ($user->can('settings.manage') || $user->hasAnyRole(['Super Admin', 'HR Manager'])));
    }
}
