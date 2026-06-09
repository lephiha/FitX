import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { BranchService } from '@/services/branch.service'
import type { BranchListParams } from '@/services/branch.service'
import type { components } from '@/api/generated'
import { ref } from 'vue'

type StoreBranchRequest = components['schemas']['StoreBranchRequest']
type UpdateBranchRequest = components['schemas']['UpdateBranchRequest']

export function useBranches() {
  const queryClient = useQueryClient()
  
  const search = ref('')
  const status = ref<'active' | 'inactive' | 'suspended' | undefined>(undefined)
  const page = ref(1)
  const perPage = ref(10)

  const queryParams = computed<BranchListParams>(() => ({
    search: search.value || undefined,
    status: status.value || undefined,
    page: page.value,
    per_page: perPage.value,
  }))

  const { data, isLoading, refetch } = useQuery({
    queryKey: ['branches', queryParams],
    queryFn: () => BranchService.list(queryParams.value),
  })

  const createMutation = useMutation({
    mutationFn: (payload: StoreBranchRequest) => BranchService.create(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['branches'] })
    },
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: UpdateBranchRequest }) =>
      BranchService.update(id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['branches'] })
    },
  })

  const deleteMutation = useMutation({
    mutationFn: (id: string) => BranchService.delete(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['branches'] })
    },
  })

  return {
    branches: computed(() => data.value?.data || []),
    meta: computed(() => data.value?.meta),
    isLoading,
    search,
    status,
    page,
    perPage,
    refetch,
    
    createBranch: createMutation.mutateAsync,
    isCreating: createMutation.isPending,
    
    updateBranch: updateMutation.mutateAsync,
    isUpdating: updateMutation.isPending,
    
    deleteBranch: deleteMutation.mutateAsync,
    isDeleting: deleteMutation.isPending,
  }
}

import { computed } from 'vue'
