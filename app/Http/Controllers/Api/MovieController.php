<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListContentRequest;
use App\Http\Resources\MovieResource;
use App\Models\Movie;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MovieController extends Controller
{
    public function index(ListContentRequest $request): AnonymousResourceCollection
    {
        return MovieResource::collection($request->applyTo(Movie::query()->with('category'))->get());
    }

    public function show(Movie $movie): MovieResource
    {
        return MovieResource::make($movie->load('category'));
    }
}
