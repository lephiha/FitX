<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CoachSchedule;
use App\Models\Booking;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Requests\Booking\UpdateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Actions\Booking\ListBookingsAction;
use App\Actions\Booking\GetBookingAction;
use App\Actions\Booking\CreateBookingAction;
use App\Actions\Booking\UpdateBookingAction;
use App\Actions\Booking\DeleteBookingAction;
use App\Actions\Booking\ConfirmBookingAction;
use App\Actions\Booking\CheckinBookingAction;
use App\Actions\Booking\CompleteBookingAction;
use App\Actions\Booking\CancelBookingAction;
use App\Actions\Booking\NoShowBookingAction;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Carbon\Carbon;

class BookingController extends Controller
{
    /**
     * Retrieve a paginated list of bookings.
     */
    public function index(Request $request, ListBookingsAction $action): JsonResponse
    {
        Gate::authorize('viewAny', Booking::class);

        $bookings = $action->execute(
            $request->query('search'),
            $request->query('status'),
            $request->query('branch_id'),
            $request->query('member_id'),
            $request->query('coach_id'),
            $request->query('date'),
            $request->query('sort_by', 'created_at'),
            $request->query('sort_order', 'desc'),
            (int) $request->query('per_page', 15)
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Bookings retrieved successfully.',
            'data' => BookingResource::collection($bookings->items()),
            'meta' => [
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
                'per_page' => $bookings->perPage(),
                'total' => $bookings->total(),
            ]
        ]);
    }

    /**
     * Store a newly created booking.
     */
    public function store(StoreBookingRequest $request, CreateBookingAction $action): JsonResponse
    {
        Gate::authorize('create', Booking::class);

        $booking = $action->execute($request->validated());

        return $this->successResponse(
            new BookingResource($booking->load(['member', 'coach', 'schedule', 'membership'])),
            'Booking created successfully.',
            201
        );
    }

    /**
     * Retrieve details of a booking.
     */
    public function show(string $id, GetBookingAction $action): JsonResponse
    {
        $booking = $action->execute($id);

        Gate::authorize('view', $booking);

        return $this->successResponse(
            new BookingResource($booking->load(['member', 'coach', 'schedule', 'membership'])),
            'Booking retrieved successfully.'
        );
    }

    /**
     * Update an existing booking's notes.
     */
    public function update(string $id, UpdateBookingRequest $request, UpdateBookingAction $action, GetBookingAction $getBookingAction): JsonResponse
    {
        $booking = $getBookingAction->execute($id);

        Gate::authorize('update', $booking);

        $updated = $action->execute($id, $request->validated());

        return $this->successResponse(
            new BookingResource($updated->load(['member', 'coach', 'schedule', 'membership'])),
            'Booking updated successfully.'
        );
    }

    /**
     * Remove the specified booking.
     */
    public function destroy(string $id, DeleteBookingAction $action, GetBookingAction $getBookingAction): JsonResponse
    {
        $booking = $getBookingAction->execute($id);

        Gate::authorize('delete', $booking);

        $action->execute($id);

        return $this->successResponse(
            null,
            'Booking deleted successfully.'
        );
    }

    /**
     * Confirm a booking.
     */
    public function confirm(string $id, ConfirmBookingAction $action, GetBookingAction $getBookingAction): JsonResponse
    {
        $booking = $getBookingAction->execute($id);

        Gate::authorize('confirm', $booking);

        $updated = $action->execute($id);

        return $this->successResponse(
            new BookingResource($updated->load(['member', 'coach', 'schedule', 'membership'])),
            'Booking confirmed successfully.'
        );
    }

    /**
     * Check-in a booking.
     */
    public function checkin(string $id, CheckinBookingAction $action, GetBookingAction $getBookingAction): JsonResponse
    {
        $booking = $getBookingAction->execute($id);

        Gate::authorize('checkin', $booking);

        $updated = $action->execute($id);

        return $this->successResponse(
            new BookingResource($updated->load(['member', 'coach', 'schedule', 'membership'])),
            'Booking checked-in successfully.'
        );
    }

    /**
     * Complete a booking.
     */
    public function complete(string $id, CompleteBookingAction $action, GetBookingAction $getBookingAction): JsonResponse
    {
        $booking = $getBookingAction->execute($id);

        Gate::authorize('complete', $booking);

        $updated = $action->execute($id);

        return $this->successResponse(
            new BookingResource($updated->load(['member', 'coach', 'schedule', 'membership'])),
            'Booking completed successfully.'
        );
    }

    /**
     * Cancel a booking.
     */
    public function cancel(string $id, CancelBookingAction $action, GetBookingAction $getBookingAction): JsonResponse
    {
        $booking = $getBookingAction->execute($id);

        Gate::authorize('cancel', $booking);

        $updated = $action->execute($id);

        return $this->successResponse(
            new BookingResource($updated->load(['member', 'coach', 'schedule', 'membership'])),
            'Booking cancelled successfully.'
        );
    }

    /**
     * Mark booking as no-show.
     */
    public function noShow(string $id, NoShowBookingAction $action, GetBookingAction $getBookingAction): JsonResponse
    {
        $booking = $getBookingAction->execute($id);

        Gate::authorize('noShow', $booking);

        $updated = $action->execute($id);

        return $this->successResponse(
            new BookingResource($updated->load(['member', 'coach', 'schedule', 'membership'])),
            'Booking marked as no-show successfully.'
        );
    }

    /**
     * Fetch available slots of a coach.
     */
    public function availableSlots(string $coachId, Request $request): JsonResponse
    {
        $date = $request->query('date');

        $query = CoachSchedule::where('coach_profile_id', $coachId);

        if ($date) {
            $query->where('schedule_date', $date);
        } else {
            $query->where('schedule_date', '>=', Carbon::today()->toDateString());
        }

        $slots = $query->orderBy('schedule_date')
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $slots
        ]);
    }

    /**
     * Register available schedule slots for a coach.
     */
    public function register(string $coachId, Request $request): JsonResponse
    {
        $request->validate([
            'schedules' => 'required|array',
            'schedules.*.schedule_date' => 'required|date_format:Y-m-d',
            'schedules.*.start_time' => 'required|string',
            'schedules.*.end_time' => 'required|string',
        ]);

        $createdSlots = [];

        foreach ($request->input('schedules') as $slotData) {
            // Extract HH:MM if it contains seconds
            $startTime = substr($slotData['start_time'], 0, 5);
            $endTime = substr($slotData['end_time'], 0, 5);

            $slot = CoachSchedule::updateOrCreate([
                'coach_profile_id' => $coachId,
                'schedule_date' => $slotData['schedule_date'],
                'start_time' => $startTime,
                'end_time' => $endTime,
            ]);

            $createdSlots[] = $slot;
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Schedule slots registered successfully.',
            'data' => $createdSlots
        ], 201);
    }

    /**
     * Delete a schedule slot for a coach.
     */
    public function destroySlot(string $coachId, string $slotId): JsonResponse
    {
        $slot = CoachSchedule::where('coach_profile_id', $coachId)
            ->where('id', $slotId)
            ->first();

        if (!$slot) {
            return response()->json([
                'status' => 'error',
                'message' => 'Schedule slot not found.'
            ], 404);
        }

        $slot->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Schedule slot deleted successfully.'
        ]);
    }
}
