<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListContentRequest;
use App\Http\Resources\SeriesResource;
use App\Models\Series;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SeriesController extends Controller
{
    public function index(ListContentRequest $request): AnonymousResourceCollection
    {
        return SeriesResource::collection($request->applyTo(Series::query()->withListingData())->get());
    }

    public function show(Series $series): SeriesResource
    {
        return SeriesResource::make(
            Series::query()->withListingData()->with('episodes')->findOrFail($series->id)
        );
    }
}
