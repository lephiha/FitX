import { ref, computed } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { MembershipService } from '@/services/membership.service'
import type { MembershipListParams, Membership } from '@/services/membership.service'
import { MemberService } from '@/services/member.service'
import { PackageService } from '@/services/package.service'
import { UserService } from '@/services/user.service'
import { BranchService } from '@/services/branch.service'

export function useMemberships() {
  const queryClient = useQueryClient()

  const search = ref('')
  const status = ref<Membership['status'] | undefined>(undefined)
  const branchId = ref<string | undefined>(undefined)
  const memberId = ref<string | undefined>(undefined)
  const coachId = ref<string | undefined>(undefined)
  const page = ref(1)

  const queryParams = computed<MembershipListParams>(() => ({
    search: search.value || undefined,
    status: status.value || undefined,
    branch_id: branchId.value || undefined,
    member_id: memberId.value || undefined,
    coach_id: coachId.value || undefined,
    sort_by: 'created_at',
    sort_order: 'desc',
    per_page: 10,
    page: page.value,
  }))

  const { data, isLoading, refetch } = useQuery({
    queryKey: ['memberships', queryParams],
    queryFn: () => MembershipService.list(queryParams.value),
  })

  // Load active members for dropdowns
  const membersQuery = useQuery({
    queryKey: ['members', 'activeDropdownList'],
    queryFn: () => MemberService.list({ per_page: 100, status: 'active' }),
  })

  // Load active packages (plans) for dropdowns
  const packagesQuery = useQuery({
    queryKey: ['packages', 'activeDropdownList'],
    queryFn: () => PackageService.list({ per_page: 100, status: 'active' }),
  })

  // Load active coaches (users with coach role) for dropdowns
  const coachesQuery = useQuery({
    queryKey: ['users', 'coachesDropdownList'],
    queryFn: () => UserService.list({ role: 'coach', per_page: 100 }),
  })

  // Load active branches for filtering
  const branchesQuery = useQuery({
    queryKey: ['branches', 'activeList'],
    queryFn: () => BranchService.list({ per_page: 100, status: 'active' }),
  })

  const createMutation = useMutation({
    mutationFn: (payload: Omit<Membership, 'id' | 'contract_number' | 'created_at' | 'updated_at'>) =>
      MembershipService.create(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['memberships'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: Partial<Membership> }) =>
      MembershipService.update(id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['memberships'] })
    },
  })

  const renewMutation = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: { package_id?: string; price_paid?: number | string; coach_id?: string | null; payment_status?: string; notes?: string } }) =>
      MembershipService.renew(id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['memberships'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  const freezeMutation = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: { reason?: string } }) =>
      MembershipService.freeze(id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['memberships'] })
    },
  })

  const unfreezeMutation = useMutation({
    mutationFn: (id: string) => MembershipService.unfreeze(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['memberships'] })
    },
  })

  const cancelMutation = useMutation({
    mutationFn: (id: string) => MembershipService.cancel(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['memberships'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  return {
    memberships: computed(() => data.value?.data || []),
    meta: computed(() => data.value?.meta),
    members: computed(() => membersQuery.data.value?.data || []),
    packages: computed(() => packagesQuery.data.value?.data || []),
    coaches: computed(() => coachesQuery.data.value?.data || []),
    branches: computed(() => branchesQuery.data.value?.data || []),
    isLoading,
    search,
    status,
    branchId,
    memberId,
    coachId,
    page,
    refetch,

    createMembership: createMutation.mutateAsync,
    isCreating: createMutation.isPending,

    updateMembership: updateMutation.mutateAsync,
    isUpdating: updateMutation.isPending,

    renewMembership: renewMutation.mutateAsync,
    isRenewing: renewMutation.isPending,

    freezeMembership: freezeMutation.mutateAsync,
    isFreezing: freezeMutation.isPending,

    unfreezeMembership: unfreezeMutation.mutateAsync,
    isUnfreezing: unfreezeMutation.isPending,

    cancelMembership: cancelMutation.mutateAsync,
    isCancelling: cancelMutation.isPending,
  }
}
