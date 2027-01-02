<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Locations')]
class LocationController extends Controller
{
    /**
     * Daftar lokasi kampus.
     *
     * Mengembalikan daftar lokasi kampus yang dipaginasi sebanyak 15 data per halaman.
     */
    public function index(): AnonymousResourceCollection
    {
        $locations = Location::query()
            ->latest()
            ->paginate(15);

        return LocationResource::collection($locations);
    }

    /**
     * Detail lokasi kampus.
     *
     * Mengembalikan detail satu lokasi kampus berdasarkan ID.
     */
    public function show(Location $location): LocationResource
    {
        return new LocationResource($location);
    }

    /**
     * Tambah lokasi kampus.
     *
     * Membuat data lokasi kampus baru. Hanya admin yang dapat mengakses.
     *
     * @status 201
     */
    public function store(StoreLocationRequest $request): JsonResponse
    {
        $location = Location::create($request->validated());

        return (new LocationResource($location))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui lokasi kampus.
     *
     * PUT mengganti seluruh data lokasi sehingga name, building, floor, room, dan capacity wajib dikirim,
     * sedangkan PATCH hanya mengubah field yang dikirim saja. Hanya admin yang dapat mengakses.
     */
    public function update(UpdateLocationRequest $request, Location $location): LocationResource
    {
        $location->update($request->validated());

        return new LocationResource($location->refresh());
    }

    /**
     * Hapus lokasi kampus.
     *
     * Menghapus lokasi kampus menggunakan soft delete. Hanya admin yang dapat mengakses.
     */
    public function destroy(Location $location): Response
    {
        $location->delete();

        return response()->noContent();
    }
}