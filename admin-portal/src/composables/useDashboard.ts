import { useQuery } from '@tanstack/vue-query'
import { BranchService } from '@/services/branch.service'
import { UserService } from '@/services/user.service'
import { CoachService } from '@/services/coach.service'
import { usePermission } from '@/composables/usePermission'
import { useAuthStore } from '@/stores/auth'

export function useDashboard() {
  const { can } = usePermission()
  const authStore = useAuthStore()

  // Only query branches count if user can manage branches
  const branchesQuery = useQuery({
    queryKey: ['dashboard', 'branchesCount'],
    queryFn: () => BranchService.list({ per_page: 1 }),
    enabled: computed(() => can('manage_branches')),
  })

  // Only query users count if user can manage users
  const usersQuery = useQuery({
    queryKey: ['dashboard', 'usersCount'],
    queryFn: () => UserService.list({ per_page: 1 }),
    enabled: computed(() => can('manage_users')),
  })

  // Only query coaches count if user can manage coaches
  const coachesQuery = useQuery({
    queryKey: ['dashboard', 'coachesCount'],
    queryFn: () => CoachService.list({ per_page: 1 }),
    enabled: computed(() => can('manage_coaches')),
  })

  // Today's Date Y-m-d format
  const todayDate = new Date().toISOString().split('T')[0]

  // If coach login, we can fetch their schedule for today.
  // If admin/manager, we fetch first active coach's schedule for today as a sample placeholder.
  const scheduleQuery = useQuery({
    queryKey: ['dashboard', 'todaySchedules', todayDate],
    queryFn: async () => {
      // If the current user has a coach profile, or we retrieve the coach list first
      let coachId = ''
      if (authStore.user?.role === 'coach') {
        // Find coach profile from list of coaches
        const listRes = await CoachService.list({ search: authStore.user.name, per_page: 1 })
        if (listRes.data && listRes.data.length > 0) {
          coachId = listRes.data[0].id || ''
        }
      } else {
        // Get the first active coach profile
        const listRes = await CoachService.list({ status: 'active', per_page: 1 })
        if (listRes.data && listRes.data.length > 0) {
          coachId = listRes.data[0].id || ''
        }
      }

      if (!coachId) return []
      const slotRes = await apiClient.get(`/coaches/${coachId}/available-slots`, { params: { date: todayDate } })
      return slotRes.data?.data || []
    },
    enabled: computed(() => can('manage_schedules')),
  })

  return {
    branchesCount: computed(() => branchesQuery.data.value?.meta?.total ?? 'N/A'),
    usersCount: computed(() => usersQuery.data.value?.meta?.total ?? 'N/A'),
    coachesCount: computed(() => coachesQuery.data.value?.meta?.total ?? 'N/A'),
    todaySchedulesCount: computed(() => scheduleQuery.data.value?.length ?? 0),
    
    isLoading: computed(() => 
      (can('manage_branches') && branchesQuery.isLoading.value) ||
      (can('manage_users') && usersQuery.isLoading.value) ||
      (can('manage_coaches') && coachesQuery.isLoading.value) ||
      (can('manage_schedules') && scheduleQuery.isLoading.value)
    ),
  }
}

import { computed } from 'vue'
import { apiClient } from '@/api/client'
