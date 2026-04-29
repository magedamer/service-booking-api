<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Service::with('provider');
        
        if ($request->has('provider_id')) {
            $query->where('provider_id', $request->provider_id);
        }
        
        $services = $query->paginate(20);
        return ServiceResource::collection($services);
    }
    
    public function store(ServiceRequest $request)
    {
        $user = $request->user();
        
        // Double-check user is a provider
        if (!$user->isProvider() || !$user->provider) {
            return response()->json([
                'message' => 'Only service providers can create services. Please create a provider profile first.'
            ], 403);
        }
        
        $service = Service::create([
            'provider_id' => $user->provider->id,
            'name' => $request->name,
            'price' => $request->price,
            'duration_minutes' => $request->duration_minutes,
            'description' => $request->description,
        ]);
        
        return new ServiceResource($service);
    }
    
    public function show($id)
    {
        $service = Service::with('provider')->findOrFail($id);
        return new ServiceResource($service);
    }
}