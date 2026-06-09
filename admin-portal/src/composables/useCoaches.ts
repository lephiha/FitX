import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { CoachService } from '@/services/coach.service'
import type { CoachListParams } from '@/services/coach.service'
import { BranchService } from '@/services/branch.service'
import type { components } from '@/api/generated'
import { ref } from 'vue'

type StoreCoachRequest = components['schemas']['StoreCoachRequest']
type UpdateCoachRequest = components['schemas']['UpdateCoachRequest']

export function useCoaches() {
  const queryClient = useQueryClient()

  const search = ref('')
  const specialty = ref('')
  const status = ref<'active' | 'inactive' | undefined>(undefined)
  const branchId = ref<string | undefined>(undefined)
  const page = ref(1)

  const queryParams = computed<CoachListParams>(() => ({
    search: search.value || undefined,
    specialty: specialty.value || undefined,
    status: status.value || undefined,
    branch_id: branchId.value || undefined,
    sort_by: 'created_at',
    sort_order: 'desc',
    per_page: 10,
  }))

  const { data, isLoading, refetch } = useQuery({
    queryKey: ['coaches', queryParams],
    queryFn: () => CoachService.list(queryParams.value),
  })

  const branchesQuery = useQuery({
    queryKey: ['branches', 'activeList'],
    queryFn: () => BranchService.list({ per_page: 100, status: 'active' }),
  })

  const createMutation = useMutation({
    mutationFn: (payload: StoreCoachRequest) => CoachService.create(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['coaches'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: UpdateCoachRequest }) =>
      CoachService.update(id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['coaches'] })
    },
  })

  const deleteMutation = useMutation({
    mutationFn: (id: string) => CoachService.delete(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['coaches'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  const activateMutation = useMutation({
    mutationFn: (id: string) => CoachService.activate(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['coaches'] })
    },
  })

  const deactivateMutation = useMutation({
    mutationFn: (id: string) => CoachService.deactivate(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['coaches'] })
    },
  })

  return {
    coaches: computed(() => data.value?.data || []),
    meta: computed(() => data.value?.meta),
    branches: computed(() => branchesQuery.data.value?.data || []),
    isLoading,
    search,
    specialty,
    status,
    branchId,
    page,
    refetch,

    createCoach: createMutation.mutateAsync,
    isCreating: createMutation.isPending,

    updateCoach: updateMutation.mutateAsync,
    isUpdating: updateMutation.isPending,

    deleteCoach: deleteMutation.mutateAsync,
    isDeleting: deleteMutation.isPending,

    activateCoach: activateMutation.mutateAsync,
    isActivating: activateMutation.isPending,

    deactivateCoach: deactivateMutation.mutateAsync,
    isDeactivating: deactivateMutation.isPending,
  }
}

import { computed } from 'vue'
