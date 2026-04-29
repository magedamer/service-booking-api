<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Service;
use App\Services\BookingService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    protected $bookingService;
    
    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }
    
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Customers can only see their own bookings
        // Providers can see bookings made by customers for their services
        if ($user->isProvider() && $user->provider) {
            $bookings = Booking::where('provider_id', $user->provider->id)
                ->with(['service', 'provider.user', 'user'])
                ->whereHas('user', function($query) {
                    $query->where('role', 'customer'); // Only show customer bookings
                })
                ->orderBy('booking_date', 'desc')
                ->orderBy('start_time', 'desc')
                ->paginate(20);
        } else {
            // Customers see their own bookings
            $bookings = $user->bookings()
                ->with(['service', 'provider.user'])
                ->orderBy('booking_date', 'desc')
                ->orderBy('start_time', 'desc')
                ->paginate(20);
        }
        
        return BookingResource::collection($bookings);
    }
    
    public function store(BookingRequest $request)
    {
        $user = $request->user();
        
        // Check if user is a provider trying to book
        if ($user->isProvider() && $user->provider) {
            $service = Service::findOrFail($request->service_id);
            
            // Check if trying to book own service
            if ($service->provider_id === $user->provider->id) {
                return response()->json([
                    'message' => 'Providers cannot book their own services. Please register as a customer to book services.',
                    'error_code' => 'SELF_BOOKING_NOT_ALLOWED'
                ], 403);
            }
        }
        
        $booking = $this->bookingService->createBooking(
            $user,
            $request->service_id,
            $request->booking_date,
            $request->start_time
        );
        
        return response()->json([
            'message' => 'Booking created successfully',
            'booking' => new BookingResource($booking->load(['service', 'provider.user']))
        ], 201);
    }
    
    public function cancel(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);
        $this->bookingService->cancelBooking($booking, $request->user());
        
        return response()->json([
            'message' => 'Booking cancelled successfully',
            'booking' => new BookingResource($booking->fresh(['service', 'provider.user']))
        ]);
    }
    
    public function getAvailableSlots($serviceId, Request $request)
    {
        $request->validate([
            'date' => 'required|date|after_or_equal:today',
        ]);
        
        $service = Service::findOrFail($serviceId);
        $slots = $this->bookingService->getAvailableSlots($service, $request->date);
        
        return response()->json($slots);
    }
    
    // Get provider's customer bookings (for provider dashboard)
    public function getProviderBookings(Request $request)
    {
        $user = $request->user();
        
        if (!$user->isProvider() || !$user->provider) {
            return response()->json([
                'message' => 'Only providers can access this endpoint.'
            ], 403);
        }
        
        $bookings = Booking::where('provider_id', $user->provider->id)
            ->where('booking_date', '>=', now()->toDateString())
            ->where('status', 'confirmed')
            ->with(['service', 'user'])
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->get();
            
        return response()->json($bookings);
    }
    
    // Get provider's statistics
    public function getProviderStats(Request $request)
    {
        $user = $request->user();
        
        if (!$user->isProvider() || !$user->provider) {
            return response()->json([
                'message' => 'Only providers can access this endpoint.'
            ], 403);
        }
        
        $stats = [
            'total_bookings' => Booking::where('provider_id', $user->provider->id)->count(),
            'upcoming_bookings' => Booking::where('provider_id', $user->provider->id)
                ->where('booking_date', '>=', now()->toDateString())
                ->where('status', 'confirmed')
                ->count(),
            'completed_bookings' => Booking::where('provider_id', $user->provider->id)
                ->where('booking_date', '<', now()->toDateString())
                ->where('status', 'confirmed')
                ->count(),
            'cancelled_bookings' => Booking::where('provider_id', $user->provider->id)
                ->where('status', 'cancelled')
                ->count(),
            'total_revenue' => Booking::where('provider_id', $user->provider->id)
                ->where('status', 'confirmed')
                ->sum('total_price'),
        ];
        
        return response()->json($stats);
    }
}