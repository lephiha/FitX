import { computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { DashboardService } from '@/services/dashboard.service'
import { useAuthStore } from '@/stores/auth'

export function useDashboard() {
  const authStore = useAuthStore()

  const statsQuery = useQuery({
    queryKey: ['dashboard', 'stats', computed(() => authStore.user?.branch_id)],
    queryFn: () => DashboardService.getStats(),
    enabled: computed(() => !!authStore.isAuthenticated && authStore.user?.role !== 'member'),
  })

  const stats = computed(() => statsQuery.data.value?.data)

  return {
    branchesCount: computed(() => {
      // If the backend doesn't return branches count directly in stats, we can display N/A or compute it
      // Actually, super admins can see branches count, but for managers, it's just their branch (1).
      // Since DashboardStats contains: total_members, active_memberships, total_coaches, today_checkins, expiring_memberships,
      // let's map:
      return authStore.user?.role === 'super_admin' ? 'All' : '1'
    }),
    usersCount: computed(() => {
      return stats.value?.total_members ?? 0
    }),
    coachesCount: computed(() => {
      return stats.value?.total_coaches ?? 0
    }),
    todaySchedulesCount: computed(() => {
      return stats.value?.today_checkins ?? 0
    }),
    activeMembershipsCount: computed(() => {
      return stats.value?.active_memberships ?? 0
    }),
    expiringMembershipsCount: computed(() => {
      return stats.value?.expiring_memberships ?? 0
    }),
    todayBookingsCount: computed(() => {
      return stats.value?.today_bookings ?? 0
    }),
    todayAttendanceCount: computed(() => {
      return stats.value?.today_attendance ?? 0
    }),
    upcomingBookingsCount: computed(() => {
      return stats.value?.upcoming_bookings ?? 0
    }),
    completedBookingsCount: computed(() => {
      return stats.value?.completed_bookings ?? 0
    }),
    cancelledBookingsCount: computed(() => {
      return stats.value?.cancelled_bookings ?? 0
    }),
    noShowBookingsCount: computed(() => {
      return stats.value?.no_show_count ?? 0
    }),
    coachUtilization: computed(() => {
      return stats.value?.coach_utilization ?? 0
    }),
    bookingOccupancy: computed(() => {
      return stats.value?.booking_occupancy ?? 0
    }),
    isLoading: statsQuery.isLoading,
    refetch: statsQuery.refetch,
  }
}
