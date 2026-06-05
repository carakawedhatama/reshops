<?php

namespace App\Http\Controllers;

use App\Http\Resources\DeviceCatalogResource;
use App\Models\DeviceCatalog;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeviceCatalogController extends Controller
{
    public function __construct(private readonly PricingService $pricing) {}

    public function index(Request $request)
    {
        $query = DeviceCatalog::query();

        if ($category = $request->string('category')->toString()) {
            $query->where('category', $category);
        }

        if ($brand = $request->string('brand')->toString()) {
            $query->where('brand', $brand);
        }

        return DeviceCatalogResource::collection(
            $query->orderBy('brand')->orderBy('model')->paginate(20),
        );
    }

    public function show(DeviceCatalog $device)
    {
        return DeviceCatalogResource::make($device);
    }

    public function quote(Request $request, DeviceCatalog $device)
    {
        $data = $request->validate([
            'condition' => ['required', Rule::in(['excellent', 'good', 'fair', 'poor'])],
        ]);

        return [
            'device_id' => $device->id,
            'brand' => $device->brand,
            'model' => $device->model,
            'base_price' => $device->base_price,
            'condition' => $data['condition'],
            'offered_price' => number_format(
                $this->pricing->calculate($device, $data['condition']),
                2, '.', '',
            ),
        ];
    }
}
