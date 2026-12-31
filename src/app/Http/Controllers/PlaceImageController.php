<?php

namespace App\Http\Controllers;

use App\Models\PlaceImage;
use App\Support\PlaceImagePath;
use App\Support\TraVinhArea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlaceImageController extends Controller
{
    public function show(Request $request, PlaceImage $image): StreamedResponse
    {
        $place = $image->place;
        $user = $request->user('web');
        $admin = $user?->isAdmin() ?? false;
        $owner = $place && ! $place->trashed() && $user?->is_active && $place->submitted_by === $user->id;
        $public = $place && ! $place->trashed() && $place->status === 'approved'
            && $place->is_public && $place->category?->is_active
            && TraVinhArea::contains($place->latitude, $place->longitude);
        abort_unless($place && ($admin || $owner || $public), 404);
        $extension = PlaceImagePath::extensionForMime($image->mime_type);
        abort_unless($extension && PlaceImagePath::isValid($image->path, $place->id), 404);
        $disk = Storage::disk('place_images');
        abort_unless($disk->exists($image->path), 404);

        return $disk->response($image->path, 'place-'.$place->id.'-'.$image->id.'.'.$extension, [
            'Content-Type' => $image->mime_type,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ], 'inline');
    }
}
