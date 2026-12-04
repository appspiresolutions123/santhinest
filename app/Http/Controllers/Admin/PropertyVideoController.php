<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePropertyVideoRequest;
use App\Models\Media;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class PropertyVideoController extends Controller
{
    /**
     * Upload the property's video, replacing the one it had.
     */
    public function store(StorePropertyVideoRequest $request, Property $property): RedirectResponse
    {
        $previous = $property->video;
        $media = Media::storeUpload($request->file('video'), 'properties/'.$property->slug.'/video', alt: $property->name, errorKey: 'video');

        $property->video()->associate($media)->save();
        $previous?->deleteWithFile();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Video uploaded.')]);

        return back();
    }

    /**
     * Remove the property's video and its file.
     */
    public function destroy(Property $property): RedirectResponse
    {
        $video = $property->video;

        $property->video()->dissociate()->save();
        $video?->deleteWithFile();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Video removed.')]);

        return back();
    }
}
