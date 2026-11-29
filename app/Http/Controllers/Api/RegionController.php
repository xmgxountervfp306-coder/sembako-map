<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegionRequest;
use App\Models\Region;

class RegionController extends Controller
{
    public function index()
    {
        return response()->json(['data' => Region::withCount('markets')->orderBy('name')->get()]);
    }

    public function show(Region $region)
    {
        return response()->json(['data' => $region->load('markets:id,region_id,name,type,is_active')]);
    }

    public function store(RegionRequest $request)
    {
        $region = Region::create($request->validated());
        return response()->json(['message' => 'Wilayah dibuat.', 'data' => $region], 201);
    }

    public function update(RegionRequest $request, Region $region)
    {
        $region->update($request->validated());
        return response()->json(['message' => 'Wilayah diperbarui.', 'data' => $region]);
    }

    public function destroy(Region $region)
    {
        if ($region->markets()->exists()) {
            return response()->json(['message' => 'Wilayah masih memiliki pasar dan tidak dapat dihapus.'], 409);
        }
        $region->delete();
        return response()->noContent();
    }
}
