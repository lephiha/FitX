import { ref, computed } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { MemberService } from '@/services/member.service'
import type { MemberListParams, Member } from '@/services/member.service'
import { BranchService } from '@/services/branch.service'
import { CoachService } from '@/services/coach.service'

export function useMembers() {
  const queryClient = useQueryClient()

  const search = ref('')
  const status = ref<'active' | 'inactive' | undefined>(undefined)
  const branchId = ref<string | undefined>(undefined)
  const coachId = ref<string | undefined>(undefined)
  const page = ref(1)

  const queryParams = computed<MemberListParams>(() => ({
    search: search.value || undefined,
    status: status.value || undefined,
    branch_id: branchId.value || undefined,
    assigned_coach_id: coachId.value || undefined,
    sort_by: 'created_at',
    sort_order: 'desc',
    per_page: 10,
    page: page.value,
  }))

  const { data, isLoading, refetch } = useQuery({
    queryKey: ['members', queryParams],
    queryFn: () => MemberService.list(queryParams.value),
  })

  const branchesQuery = useQuery({
    queryKey: ['branches', 'activeList'],
    queryFn: () => BranchService.list({ per_page: 100, status: 'active' }),
  })

  // We load coaches cross-referenced in User lists or via Coach profiles
  const coachesQuery = useQuery({
    queryKey: ['coaches', 'activeList'],
    queryFn: () => CoachService.list({ per_page: 100, status: 'active' }),
  })

  const createMutation = useMutation({
    mutationFn: (payload: Omit<Member, 'id' | 'created_at' | 'updated_at'>) => MemberService.create(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['members'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: Partial<Member> }) =>
      MemberService.update(id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['members'] })
    },
  })

  const deleteMutation = useMutation({
    mutationFn: (id: string) => MemberService.delete(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['members'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  const assignCoachMutation = useMutation({
    mutationFn: ({ id, coachId }: { id: string; coachId: string | null }) =>
      MemberService.assignCoach(id, coachId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['members'] })
    },
  })

  return {
    members: computed(() => data.value?.data || []),
    meta: computed(() => data.value?.meta),
    branches: computed(() => branchesQuery.data.value?.data || []),
    coaches: computed(() => coachesQuery.data.value?.data || []),
    isLoading,
    search,
    status,
    branchId,
    coachId,
    page,
    refetch,

    createMember: createMutation.mutateAsync,
    isCreating: createMutation.isPending,

    updateMember: updateMutation.mutateAsync,
    isUpdating: updateMutation.isPending,

    deleteMember: deleteMutation.mutateAsync,
    isDeleting: deleteMutation.isPending,

    assignCoach: assignCoachMutation.mutateAsync,
    isAssigningCoach: assignCoachMutation.isPending,
  }
}
