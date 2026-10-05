<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key');

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:191',
            'company_email' => 'required|email|max:191',
            'company_phone' => 'nullable|string|max:50',
            'company_address' => 'nullable|string|max:500',
            'company_website' => 'nullable|string|max:191',
            'default_grace_period' => 'required|integer|min:0|max:120',
            'overtime_rate' => 'required|numeric|min:1.0|max:3.0',
            'allow_employee_web_clock' => 'nullable|boolean',
        ]);

        foreach ($validated as $key => $value) {
            Setting::set($key, (string) $value, 'general');
        }

        // Handle checkbox boolean
        Setting::set('allow_employee_web_clock', $request->has('allow_employee_web_clock') ? '1' : '0', 'attendance');

        return redirect()->route('admin.settings.index')->with('success', 'System settings saved successfully.');
    }
}
