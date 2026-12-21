<?php

namespace App\Http\Controllers\Api\Account;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * The switches on the profile screen. Only the preferences sent change.
 */
class PreferencesController extends Controller
{
    public function update(Request $request): UserResource
    {
        $validated = $request->validate(array_map(
            fn () => ['sometimes', 'boolean'],
            User::DEFAULT_PREFERENCES,
        ));

        $user = $request->user();
        $user->forceFill([
            'preferences' => [...$user->preferenceValues(), ...array_map('boolval', $validated)],
        ])->save();

        return new UserResource($user);
    }
}
