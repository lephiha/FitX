<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BookingStatus;
use App\Repositories\Contracts\BookingRepositoryInterface;
use App\Models\Booking;
use App\Models\Member;
use App\Models\User;
use App\Models\CoachSchedule;
use App\Models\Membership;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class BookingService extends BaseService
{
    public function __construct(protected BookingRepositoryInterface $bookingRepository)
    {
    }

    /**
     * Get paginated bookings.
     */
    public function getBookings(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        ?string $memberId = null,
        ?string $coachId = null,
        ?string $date = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->bookingRepository->getBookings(
            $search,
            $status,
            $branchId,
            $memberId,
            $coachId,
            $date,
            $sortBy,
            $sortOrder,
            $perPage
        );
    }

    /**
     * Find booking by ID.
     */
    public function getBookingById(string $id): Booking
    {
        /** @var Booking */
        return $this->bookingRepository->findOrFail($id);
    }

    /**
     * Create new booking with strict validations and snapshots.
     */
    public function createBooking(array $data): Booking
    {
        return $this->transaction(function () use ($data) {
            $member = Member::findOrFail($data['member_id']);
            $coach = User::findOrFail($data['coach_id']);
            $schedule = CoachSchedule::findOrFail($data['coach_schedule_id']);

            $bookingDate = Carbon::parse($schedule->schedule_date)->toDateString();

            // 1. Coach Schedule branch validation
            // Coach profile is retrieved via hasOne, we find coach user branch_id
            if ($member->branch_id !== $coach->branch_id) {
                throw ValidationException::withMessages([
                    'coach_id' => ['Coach belongs to a different branch.'],
                ]);
            }

            // Manager branch isolation check
            $currentUser = auth('api')->user();
            if ($currentUser && $currentUser->role === 'manager') {
                if ($member->branch_id !== $currentUser->branch_id) {
                    throw ValidationException::withMessages([
                        'member_id' => ['Forbidden. Member is from another branch.'],
                    ]);
                }
            }

            // 2. Strong Membership Validation
            // Fetch membership active, valid for booking date, belongs to same branch, not frozen
            $validMembership = Membership::where('member_id', $member->id)
                ->where('status', 'active')
                ->where('start_date', '<=', $bookingDate)
                ->where('end_date', '>=', $bookingDate)
                ->first();

            if (!$validMembership) {
                $frozen = Membership::where('member_id', $member->id)
                    ->where('status', 'frozen')
                    ->first();
                if ($frozen) {
                    throw ValidationException::withMessages([
                        'member_id' => ['Membership is currently frozen.'],
                    ]);
                }
                throw ValidationException::withMessages([
                    'member_id' => ['Member has no active membership valid for this booking date.'],
                ]);
            }

            // Session check
            if ($validMembership->plan->sessions_count > 0 && $validMembership->remaining_sessions <= 0) {
                throw ValidationException::withMessages([
                    'member_id' => ['No remaining sessions left on this membership plan.'],
                ]);
            }

            // 3. Coach Schedule capacity check
            $maxCapacity = 1;
            if (isset($schedule->max_capacity)) {
                $maxCapacity = (int) $schedule->max_capacity;
            }

            $activeBookingsCount = Booking::where('coach_schedule_id', $schedule->id)
                ->whereNotIn('status', [BookingStatus::CANCELLED])
                ->count();

            if ($activeBookingsCount >= $maxCapacity) {
                throw ValidationException::withMessages([
                    'coach_schedule_id' => ['This schedule slot has reached maximum capacity.'],
                ]);
            }

            // 4. Overlapping booking checks
            $startTime = $schedule->start_time;
            $endTime = $schedule->end_time;

            // Member overlap check
            $overlappingMember = Booking::where('member_id', $member->id)
                ->where('booking_date', $bookingDate)
                ->whereNotIn('status', [BookingStatus::CANCELLED])
                ->whereHas('schedule', function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                      ->where('end_time', '>', $startTime);
                })
                ->exists();

            if ($overlappingMember) {
                throw ValidationException::withMessages([
                    'coach_schedule_id' => ['Member already has an overlapping booking for this time slot.'],
                ]);
            }

            // Coach overlap check
            $overlappingCoach = Booking::where('coach_id', $coach->id)
                ->where('booking_date', $bookingDate)
                ->whereNotIn('status', [BookingStatus::CANCELLED])
                ->whereHas('schedule', function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                      ->where('end_time', '>', $startTime);
                })
                ->exists();

            if ($overlappingCoach) {
                throw ValidationException::withMessages([
                    'coach_schedule_id' => ['Coach is already booked for this time slot.'],
                ]);
            }

            // 5. Generate snapshots
            $coachSnapshot = [
                'id' => $coach->id,
                'name' => $coach->name,
                'email' => $coach->email,
                'phone' => $coach->phone,
                'employee_code' => $coach->coachProfile->employee_code ?? null,
            ];

            $memberSnapshot = [
                'id' => $member->id,
                'member_code' => $member->member_code,
                'full_name' => $member->full_name,
                'phone' => $member->phone,
                'email' => $member->email,
            ];

            $membershipSnapshot = [
                'id' => $validMembership->id,
                'contract_number' => $validMembership->contract_number,
                'plan_name' => $validMembership->plan->name ?? null,
                'price_paid' => $validMembership->price_paid,
                'remaining_sessions' => $validMembership->remaining_sessions,
                'start_date' => $validMembership->start_date ? $validMembership->start_date->toDateString() : null,
                'end_date' => $validMembership->end_date ? $validMembership->end_date->toDateString() : null,
            ];

            // Create booking
            /** @var Booking */
            return $this->bookingRepository->create([
                'member_id' => $member->id,
                'coach_id' => $coach->id,
                'coach_schedule_id' => $schedule->id,
                'membership_id' => $validMembership->id,
                'booking_date' => $bookingDate,
                'status' => BookingStatus::PENDING,
                'notes' => $data['notes'] ?? null,
                'coach_snapshot' => $coachSnapshot,
                'member_snapshot' => $memberSnapshot,
                'membership_snapshot' => $membershipSnapshot,
            ]);
        });
    }

    /**
     * Update booking notes.
     */
    public function updateBooking(string $id, array $data): Booking
    {
        return $this->transaction(function () use ($id, $data) {
            $booking = $this->getBookingById($id);
            return $this->bookingRepository->update($booking->id, [
                'notes' => $data['notes'] ?? $booking->notes,
            ]);
        });
    }

    /**
     * Confirm booking.
     */
    public function confirmBooking(string $id): Booking
    {
        return $this->transaction(function () use ($id) {
            $booking = $this->getBookingById($id);

            if ($booking->status === BookingStatus::COMPLETED) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot confirm a completed booking.'],
                ]);
            }

            if ($booking->status === BookingStatus::CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot confirm a cancelled booking.'],
                ]);
            }

            return $this->bookingRepository->update($booking->id, [
                'status' => BookingStatus::CONFIRMED,
                'confirmed_at' => Carbon::now()->toDateTimeString(),
            ]);
        });
    }

    /**
     * Check-in booking.
     */
    public function checkinBooking(string $id): Booking
    {
        return $this->transaction(function () use ($id) {
            /** @var Booking $booking */
            $booking = $this->getBookingById($id);
            $oldStatus = $booking->status;

            if ($oldStatus === BookingStatus::CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot check-in a cancelled booking.'],
                ]);
            }

            if ($oldStatus === BookingStatus::COMPLETED) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot check-in a completed booking.'],
                ]);
            }

            // Session-based membership decrement logic
            if (!in_array($oldStatus, [BookingStatus::CHECKED_IN, BookingStatus::COMPLETED], true)) {
                $membership = $booking->membership;
                if ($membership && $membership->plan->sessions_count > 0) {
                    if ($membership->remaining_sessions <= 0) {
                        throw ValidationException::withMessages([
                            'status' => ['No remaining sessions left on this membership plan.'],
                        ]);
                    }
                    $membership->decrement('remaining_sessions');
                }
            }

            return $this->bookingRepository->update($booking->id, [
                'status' => BookingStatus::CHECKED_IN,
                'checked_in_at' => Carbon::now()->toDateTimeString(),
            ]);
        });
    }

    /**
     * Complete booking.
     */
    public function completeBooking(string $id): Booking
    {
        return $this->transaction(function () use ($id) {
            /** @var Booking $booking */
            $booking = $this->getBookingById($id);
            $oldStatus = $booking->status;

            if ($oldStatus === BookingStatus::PENDING) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot complete a pending booking.'],
                ]);
            }

            if ($oldStatus === BookingStatus::CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot complete a cancelled booking.'],
                ]);
            }

            // Decrement session if we didn't check in but jumped to complete
            if (!in_array($oldStatus, [BookingStatus::CHECKED_IN, BookingStatus::COMPLETED], true)) {
                $membership = $booking->membership;
                if ($membership && $membership->plan->sessions_count > 0) {
                    if ($membership->remaining_sessions <= 0) {
                        throw ValidationException::withMessages([
                            'status' => ['No remaining sessions left on this membership plan.'],
                        ]);
                    }
                    $membership->decrement('remaining_sessions');
                }
            }

            return $this->bookingRepository->update($booking->id, [
                'status' => BookingStatus::COMPLETED,
                'completed_at' => Carbon::now()->toDateTimeString(),
            ]);
        });
    }

    /**
     * Cancel booking.
     */
    public function cancelBooking(string $id): Booking
    {
        return $this->transaction(function () use ($id) {
            $booking = $this->getBookingById($id);

            // Double check RBAC permission for Member cancelling confirmed
            $currentUser = auth('api')->user();
            if ($currentUser && $currentUser->role === 'member') {
                if ($booking->status !== BookingStatus::PENDING) {
                    throw ValidationException::withMessages([
                        'status' => ['Members can only cancel pending bookings before confirmation.'],
                    ]);
                }
            }

            if ($booking->status === BookingStatus::COMPLETED) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot cancel a completed booking.'],
                ]);
            }

            return $this->bookingRepository->update($booking->id, [
                'status' => BookingStatus::CANCELLED,
                'cancelled_at' => Carbon::now()->toDateTimeString(),
            ]);
        });
    }

    /**
     * Mark booking as no-show.
     */
    public function noShowBooking(string $id): Booking
    {
        return $this->transaction(function () use ($id) {
            $booking = $this->getBookingById($id);

            if ($booking->status === BookingStatus::COMPLETED) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot mark a completed booking as no-show.'],
                ]);
            }

            if ($booking->status === BookingStatus::CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot mark a cancelled booking as no-show.'],
                ]);
            }

            return $this->bookingRepository->update($booking->id, [
                'status' => BookingStatus::NO_SHOW,
            ]);
        });
    }

    /**
     * Delete booking (Soft Delete).
     */
    public function deleteBooking(string $id): bool
    {
        return $this->transaction(function () use ($id) {
            $booking = $this->getBookingById($id);

            if ($booking->status === BookingStatus::COMPLETED) {
                throw ValidationException::withMessages([
                    'status' => ['Completed bookings cannot be deleted.'],
                ]);
            }

            return $this->bookingRepository->delete($id);
        });
    }
}
