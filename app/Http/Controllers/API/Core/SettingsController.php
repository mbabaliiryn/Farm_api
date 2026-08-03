<?php

namespace App\Http\Controllers\API\Core;

use App\Http\Controllers\Controller;
use App\Models\Core\Settings;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function show()
    {
        $settings = Settings::firstOrCreate(
            ['user_id' => auth()->id()],
            [
                'currency' => 'USD',
                'notifications' => [
                    'email' => true,
                    'push' => true,
                    'health_alerts' => true,
                    'inventory_alerts' => true
                ]
            ]
        );

        return response()->json($settings);
    }

    public function update(Request $request)
    {
        $settings = Settings::updateOrCreate(
            ['user_id' => auth()->id()],
            $request->all()
        );

        return response()->json($settings);
    }
}


