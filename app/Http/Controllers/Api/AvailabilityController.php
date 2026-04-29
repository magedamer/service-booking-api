<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvailabilityRequest;
use App\Models\Availability;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function store(AvailabilityRequest $request)
    {
        $user = $request->user();
        
        if (!$user->isProvider() || !$user->provider) {
            return response()->json([
                'message' => 'Only service providers can set availability. Please create a provider profile first.'
            ], 403);
        }
        
        // Check for overlapping availability
        $exists = Availability::where('provider_id', $user->provider->id)
            ->where('day_of_week', $request->day_of_week)
            ->where(function ($query) use ($request) {
                $query->whereBetween('start_time', [$request->start_time, $request->end_time])
                      ->orWhereBetween('end_time', [$request->start_time, $request->end_time])
                      ->orWhere(function ($q) use ($request) {
                          $q->where('start_time', '<=', $request->start_time)
                            ->where('end_time', '>=', $request->end_time);
                      });
            })
            ->exists();
        
        if ($exists) {
            return response()->json([
                'message' => 'Availability overlaps with existing schedule'
            ], 400);
        }
        
        $availability = Availability::create([
            'provider_id' => $user->provider->id,
            'day_of_week' => $request->day_of_week,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
        ]);
        
        return response()->json($availability, 201);
    }
    
    public function getProviderAvailabilities($id)
    {
        $availabilities = Availability::where('provider_id', $id)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
            
        return response()->json($availabilities);
    }

}