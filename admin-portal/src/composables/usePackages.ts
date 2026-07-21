import { ref, computed } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { PackageService } from '@/services/package.service'
import type { PackageListParams, Package } from '@/services/package.service'
import { BranchService } from '@/services/branch.service'

export function usePackages() {
  const queryClient = useQueryClient()

  const search = ref('')
  const status = ref<'active' | 'inactive' | undefined>(undefined)
  const branchId = ref<string | undefined>(undefined)
  const page = ref(1)

  const queryParams = computed<PackageListParams>(() => ({
    search: search.value || undefined,
    status: status.value || undefined,
    branch_id: branchId.value || undefined,
    sort_by: 'created_at',
    sort_order: 'desc',
    per_page: 10,
    page: page.value,
  }))

  const { data, isLoading, refetch } = useQuery({
    queryKey: ['packages', queryParams],
    queryFn: () => PackageService.list(queryParams.value),
  })

  const branchesQuery = useQuery({
    queryKey: ['branches', 'activeList'],
    queryFn: () => BranchService.list({ per_page: 100, status: 'active' }),
  })

  const createMutation = useMutation({
    mutationFn: (payload: Omit<Package, 'id' | 'created_at' | 'updated_at'>) => PackageService.create(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['packages'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: Partial<Package> }) =>
      PackageService.update(id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['packages'] })
    },
  })

  const deleteMutation = useMutation({
    mutationFn: (id: string) => PackageService.delete(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['packages'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  return {
    packages: computed(() => data.value?.data || []),
    meta: computed(() => data.value?.meta),
    branches: computed(() => branchesQuery.data.value?.data || []),
    isLoading,
    search,
    status,
    branchId,
    page,
    refetch,

    createPackage: createMutation.mutateAsync,
    isCreating: createMutation.isPending,

    updatePackage: updateMutation.mutateAsync,
    isUpdating: updateMutation.isPending,

    deletePackage: deleteMutation.mutateAsync,
    isDeleting: deleteMutation.isPending,
  }
}
