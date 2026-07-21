<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Booking;
use App\Repositories\Contracts\BookingRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BookingRepository extends BaseRepository implements BookingRepositoryInterface
{
    /**
     * Specify Model class.
     */
    public function model(): string
    {
        return Booking::class;
    }

    /**
     * Search, filter, and paginate bookings.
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
        $query = $this->model->newQuery();

        if (!empty($this->with)) {
            $query->with($this->with);
        }

        // Branch Isolation: managers only view bookings of members in their branch
        $currentUser = auth('api')->user();
        if ($currentUser) {
            if ($currentUser->role === 'manager') {
                $query->whereHas('member', function ($q) use ($currentUser) {
                    $q->where('branch_id', $currentUser->branch_id);
                });
            } elseif ($currentUser->role === 'coach') {
                // Coach only views bookings assigned to them
                $query->where('coach_id', $currentUser->id);
            } elseif ($currentUser->role === 'member') {
                // Member only views their own bookings
                $query->whereHas('member', function ($q) use ($currentUser) {
                    $q->where('email', $currentUser->email)
                      ->orWhere('phone', $currentUser->phone);
                });
            } else {
                // Super Admin can filter by branchId
                if (!empty($branchId)) {
                    $query->whereHas('member', function ($q) use ($branchId) {
                        $q->where('branch_id', $branchId);
                    });
                }
            }
        }

        // Search: member name, phone, coach name, notes
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                  ->orWhereHas('member', function ($mq) use ($search) {
                      $mq->where('full_name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  })
                  ->orWhereHas('coach', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter status
        if (!empty($status)) {
            $query->where('status', $status);
        }

        // Filter memberId
        if (!empty($memberId)) {
            $query->where('member_id', $memberId);
        }

        // Filter coachId
        if (!empty($coachId)) {
            $query->where('coach_id', $coachId);
        }

        // Filter date
        if (!empty($date)) {
            $query->whereDate('booking_date', $date);
        }

        // Sorting
        $allowedSortColumns = ['booking_date', 'status', 'created_at'];
        $sortBy = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'created_at';
        $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc'], true) ? strtolower($sortOrder) : 'desc';

        $query->orderBy($sortBy, $sortOrder);

        $results = $query->paginate($perPage);

        $this->resetRepository();

        return $results;
    }
}
