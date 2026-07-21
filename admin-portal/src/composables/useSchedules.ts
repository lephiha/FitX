import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { CoachService } from '@/services/coach.service'
import { ScheduleService } from '@/services/schedule.service'
import type { RegisterScheduleSlot } from '@/services/schedule.service'
import { ref, computed } from 'vue'

export function useSchedules() {
  const queryClient = useQueryClient()
  const selectedCoachId = ref<string>('')

  // Load coaches to choose from
  const coachesQuery = useQuery({
    queryKey: ['schedules', 'coachesList'],
    queryFn: () => CoachService.list({ status: 'active', per_page: 100 }),
  })

  // Set default coach once loaded
  const coaches = computed(() => coachesQuery.data.value?.data || [])
  
  const createSlotMutation = useMutation({
    mutationFn: ({ coachId, slots }: { coachId: string; slots: RegisterScheduleSlot[] }) =>
      ScheduleService.register(coachId, slots),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['slots'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  const deleteSlotMutation = useMutation({
    mutationFn: ({ coachId, slotId }: { coachId: string; slotId: string }) =>
      ScheduleService.delete(coachId, slotId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['slots'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  // Fetch slots for a list of dates
  const fetchCoachSlots = async (coachId: string, dates: string[]) => {
    if (!coachId) return []
    try {
      const results = await Promise.all(
        dates.map((date) => ScheduleService.getAvailableSlots(coachId, date))
      )
      // Flatten arrays
      return results.flatMap((res) => res.data || [])
    } catch (e) {
      console.error('Failed to fetch slots for dates', dates, e)
      return []
    }
  }

  return {
    coaches,
    selectedCoachId,
    isLoadingCoaches: coachesQuery.isLoading,
    
    registerSlots: createSlotMutation.mutateAsync,
    isRegistering: createSlotMutation.isPending,
    
    deleteSlot: deleteSlotMutation.mutateAsync,
    isDeletingSlot: deleteSlotMutation.isPending,
    
    fetchCoachSlots,
  }
}
