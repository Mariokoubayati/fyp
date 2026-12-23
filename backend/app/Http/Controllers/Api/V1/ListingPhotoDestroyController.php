<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ListingResource;
use App\Models\Listing;
use App\Models\ListingPhoto;
use Illuminate\Support\Facades\Gate;

class ListingPhotoDestroyController extends Controller
{
    /**
     * Remove one photo (seller only, not once it is sold).
     */
    public function __invoke(Listing $listing, ListingPhoto $photo): ListingResource
    {
        Gate::authorize('update', $listing);
        abort_if($listing->status === ListingStatus::Sold, 409, 'A sold listing cannot be edited.');

        $photo->delete();

        return new ListingResource($listing->load(['seller', 'course', 'photos']));
    }
}
