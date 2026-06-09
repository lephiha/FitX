import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { UserService } from '@/services/user.service'
import type { UserListParams } from '@/services/user.service'
import { BranchService } from '@/services/branch.service'
import type { components } from '@/api/generated'
import { ref } from 'vue'

type StoreUserRequest = components['schemas']['StoreUserRequest']
type UpdateUserRequest = components['schemas']['UpdateUserRequest']

export function useUsers() {
  const queryClient = useQueryClient()

  const search = ref('')
  const role = ref<'super_admin' | 'manager' | 'coach' | 'member' | undefined>(undefined)
  const branchId = ref<string | undefined>(undefined)
  const page = ref(1)
  const perPage = ref(10)

  const queryParams = computed<UserListParams>(() => ({
    search: search.value || undefined,
    role: role.value || undefined,
    branch_id: branchId.value || undefined,
    page: page.value,
    per_page: perPage.value,
  }))

  const { data, isLoading, refetch } = useQuery({
    queryKey: ['users', queryParams],
    queryFn: () => UserService.list(queryParams.value),
  })

  // Also load list of active branches for select dropdowns
  const branchesQuery = useQuery({
    queryKey: ['branches', 'activeList'],
    queryFn: () => BranchService.list({ per_page: 100, status: 'active' }),
  })

  const createMutation = useMutation({
    mutationFn: (payload: StoreUserRequest) => UserService.create(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['users'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: UpdateUserRequest }) =>
      UserService.update(id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['users'] })
    },
  })

  const deleteMutation = useMutation({
    mutationFn: (id: string) => UserService.delete(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['users'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  const activateMutation = useMutation({
    mutationFn: (id: string) => UserService.activate(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['users'] })
    },
  })

  const deactivateMutation = useMutation({
    mutationFn: (id: string) => UserService.deactivate(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['users'] })
    },
  })

  const resetPasswordMutation = useMutation({
    mutationFn: ({ id, password }: { id: string; password: string }) =>
      UserService.resetPassword(id, password),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['users'] })
    },
  })

  return {
    users: computed(() => data.value?.data || []),
    meta: computed(() => data.value?.meta),
    branches: computed(() => branchesQuery.data.value?.data || []),
    isLoading,
    search,
    role,
    branchId,
    page,
    perPage,
    refetch,

    createUser: createMutation.mutateAsync,
    isCreating: createMutation.isPending,

    updateUser: updateMutation.mutateAsync,
    isUpdating: updateMutation.isPending,

    deleteUser: deleteMutation.mutateAsync,
    isDeleting: deleteMutation.isPending,

    activateUser: activateMutation.mutateAsync,
    isActivating: activateMutation.isPending,

    deactivateUser: deactivateMutation.mutateAsync,
    isDeactivating: deactivateMutation.isPending,

    resetUserPassword: resetPasswordMutation.mutateAsync,
    isResetting: resetPasswordMutation.isPending,
  }
}

import { computed } from 'vue'
