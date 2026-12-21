<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CurrentUserController extends Controller
{
    /**
     * The signed-in person, or `data: null` for guests (the app asks on every visit, so a guest is not an error).
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => $user ? (new UserResource($user))->resolve($request) : null]);
    }
}
