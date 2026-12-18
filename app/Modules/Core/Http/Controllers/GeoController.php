<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\District;
use App\Modules\Core\Models\Division;
use App\Modules\Core\Models\Upazila;
use Illuminate\Http\JsonResponse;

/**
 * Bangladesh address lookups for dependent selects (division → district → upazila).
 */
class GeoController extends Controller
{
    public function divisions(): JsonResponse
    {
        return response()->json(Division::query()->orderBy('name')->get()->map(fn (Division $d): array => ['id' => $d->id, 'name' => $d->localName()]));
    }

    public function districts(Division $division): JsonResponse
    {
        return response()->json($division->districts()->orderBy('name')->get()->map(fn (District $d): array => ['id' => $d->id, 'name' => $d->localName()]));
    }

    public function upazilas(District $district): JsonResponse
    {
        return response()->json($district->upazilas()->orderBy('name')->get()->map(fn (Upazila $u): array => ['id' => $u->id, 'name' => $u->localName()]));
    }
}
