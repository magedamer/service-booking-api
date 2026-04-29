<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProviderRequest;
use App\Http\Resources\ProviderResource;
use App\Models\Provider;
use Illuminate\Support\Facades\DB;

class ProviderController extends Controller
{
    public function index()
    {
        $providers = Provider::with(['services', 'user'])->paginate(20);
        return ProviderResource::collection($providers);
    }
    
    public function store(ProviderRequest $request)
    {
        $user = $request->user();
        
        // Check if user already has a provider profile
        if ($user->provider) {
            return response()->json([
                'message' => 'User already has a provider profile'
            ], 400);
        }
        
        $provider = DB::transaction(function () use ($request, $user) {
            $provider = Provider::create([
                'user_id' => $user->id,
                'business_name' => $request->business_name,
                'phone' => $request->phone,
                'description' => $request->description,
                'address' => $request->address,
            ]);
            
            // Update user role
            $user->update(['role' => 'provider']);
            
            return $provider;
        });
        
        return new ProviderResource($provider->load('user'));
    }
    
    public function show($id)
    {
        $provider = Provider::with(['services', 'user'])->findOrFail($id);
        return new ProviderResource($provider);
    }
}