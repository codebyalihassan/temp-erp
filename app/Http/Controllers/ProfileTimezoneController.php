<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ProfileTimezoneController extends Controller
{
    public function update(Request $request)
    {
        $user = $request->user();
        if (!$user instanceof User) {
            abort(403);
        }

        $data = $request->validate([
            'display_timezone' => 'required|in:' . implode(',', array_keys(User::DISPLAY_TIMEZONES)),
        ]);

        if (!Schema::hasColumn('users', 'display_timezone')) {
            return redirect()
                ->route('voyager.profile')
                ->with([
                    'message' => 'Run the display_timezone SQL on the users table first.',
                    'alert-type' => 'error',
                ]);
        }

        $user->display_timezone = $data['display_timezone'];
        $user->save();

        $label = User::DISPLAY_TIMEZONES[$data['display_timezone']];

        return redirect()
            ->route('voyager.profile')
            ->with([
                'message' => 'Time display set to ' . $label . '.',
                'alert-type' => 'success',
            ]);
    }
}
