<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Service;
use App\Models\Availability;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function getAvailableSlots(Service $service, string $date): array
    {
        $dateObj = Carbon::parse($date);
        
        // Don't allow past dates
        if ($dateObj->isPast()) {
            return [];
        }
        
        $dayOfWeek = $dateObj->dayOfWeek;
        
        // Get provider availability for this day
        $availability = Availability::where('provider_id', $service->provider_id)
            ->where('day_of_week', $dayOfWeek)
            ->first();
        
        if (!$availability) {
            return [];
        }
        
        // Generate all possible time slots
        $slots = $this->generateTimeSlots(
            $availability->start_time,
            $availability->end_time,
            $service->duration_minutes
        );
        
        // Get booked slots for this date (excluding cancelled bookings)
        $bookedSlots = Booking::where('provider_id', $service->provider_id)
            ->where('booking_date', $date)
            ->where('status', 'confirmed')
            ->get(['start_time', 'end_time']);
        
        // Filter out booked slots
        $availableSlots = array_filter($slots, function($slot) use ($bookedSlots, $service) {
            $slotStart = Carbon::parse($slot);
            $slotEnd = (clone $slotStart)->addMinutes($service->duration_minutes);
            
            foreach ($bookedSlots as $booked) {
                $bookedStart = Carbon::parse($booked->start_time);
                $bookedEnd = Carbon::parse($booked->end_time);
                
                // Check for overlap
                if ($slotStart < $bookedEnd && $slotEnd > $bookedStart) {
                    return false;
                }
            }
            
            return true;
        });
        
        return array_values($availableSlots);
    }
    
    private function generateTimeSlots($startTime, $endTime, int $durationMinutes): array
    {
        $slots = [];
        $current = Carbon::parse($startTime);
        $end = Carbon::parse($endTime);
        
        while ($current->copy()->addMinutes($durationMinutes) <= $end) {
            $slots[] = $current->format('H:i');
            $current->addMinutes($durationMinutes);
        }
        
        return $slots;
    }
    
    public function createBooking($user, int $serviceId, string $date, string $startTime): Booking
    {
        $service = Service::with('provider')->findOrFail($serviceId);
        $dateObj = Carbon::parse($date);
        $startTimeObj = Carbon::parse($startTime);
        $endTimeObj = (clone $startTimeObj)->addMinutes($service->duration_minutes);
        
        // Validate booking constraints
        $this->validateBookingConstraints($service, $dateObj, $startTimeObj, $endTimeObj, $user);
        
        // Use transaction to prevent race conditions
        return DB::transaction(function () use ($user, $service, $date, $startTimeObj, $endTimeObj) {
            // Double-check with lock for pending transactions
            $existingBooking = Booking::where('provider_id', $service->provider_id)
                ->where('booking_date', $date)
                ->where('status', 'confirmed')
                ->where(function ($query) use ($startTimeObj, $endTimeObj) {
                    $query->whereBetween('start_time', [$startTimeObj, $endTimeObj])
                          ->orWhereBetween('end_time', [$startTimeObj, $endTimeObj])
                          ->orWhere(function ($q) use ($startTimeObj, $endTimeObj) {
                              $q->where('start_time', '<=', $startTimeObj)
                                ->where('end_time', '>=', $endTimeObj);
                          });
                })
                ->lockForUpdate()
                ->exists();
            
            if ($existingBooking) {
                throw ValidationException::withMessages([
                    'start_time' => ['This time slot is already booked.']
                ]);
            }
            
            return Booking::create([
                'user_id' => $user->id,
                'service_id' => $service->id,
                'provider_id' => $service->provider_id,
                'booking_date' => $date,
                'start_time' => $startTimeObj,
                'end_time' => $endTimeObj,
                'total_price' => $service->price,
                'status' => 'confirmed',
            ]);
        });
    }
    
    private function validateBookingConstraints(Service $service, Carbon $dateObj, Carbon $startTimeObj, Carbon $endTimeObj, $user): void
    {
        // Check if date is in the past
        if ($dateObj->isPast()) {
            throw ValidationException::withMessages([
                'booking_date' => ['Booking date cannot be in the past.']
            ]);
        }
        
        // PREVENT PROVIDERS FROM BOOKING THEIR OWN SERVICES
        // Check if user is trying to book their own service
        if ($user->isProvider() && $user->provider && $user->provider->id === $service->provider_id) {
            throw ValidationException::withMessages([
                'service_id' => ['Providers cannot book their own services. Please use a customer account to book.']
            ]);
        }
        
        // Check if within provider availability
        $availability = Availability::where('provider_id', $service->provider_id)
            ->where('day_of_week', $dateObj->dayOfWeek)
            ->where('start_time', '<=', $startTimeObj)
            ->where('end_time', '>=', $endTimeObj)
            ->first();
        
        if (!$availability) {
            throw ValidationException::withMessages([
                'start_time' => ['The selected time is outside provider\'s working hours.']
            ]);
        }
    }
    
    public function cancelBooking(Booking $booking, $user): void
    {
        // Only the customer who made the booking can cancel
        if ($booking->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'booking' => ['You are not authorized to cancel this booking.']
            ]);
        }
        
        if (!$booking->isCancellable()) {
            throw ValidationException::withMessages([
                'booking' => ['This booking cannot be cancelled.']
            ]);
        }
        
        $booking->update(['status' => 'cancelled']);
    }
}