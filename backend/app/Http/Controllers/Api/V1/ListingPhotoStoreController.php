<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreListingPhotoRequest;
use App\Http\Resources\Api\V1\ListingResource;
use App\Models\Listing;
use App\Services\Marketplace\PhotoStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ListingPhotoStoreController extends Controller
{
    /**
     * Add one photo to a listing (seller only, not once it is sold).
     */
    public function __invoke(StoreListingPhotoRequest $request, Listing $listing, PhotoStore $photos): JsonResponse
    {
        DB::transaction(function () use ($request, $listing, $photos): void {
            // The lock makes photos sent at the same moment wait for each other, so the limit holds.
            $locked = Listing::whereKey($listing->id)->lockForUpdate()->firstOrFail();

            abort_if($locked->status === ListingStatus::Sold, 409, 'A sold listing cannot be edited.');
            abort_if($locked->photos()->count() >= Listing::MAX_PHOTOS, 409, 'A listing can have up to '.Listing::MAX_PHOTOS.' photos.');

            $locked->photos()->create(['file' => $photos->save($request->file('photo'))]);
        });

        return (new ListingResource($listing->load(['seller', 'course', 'photos'])))->response()->setStatusCode(201);
    }
}
