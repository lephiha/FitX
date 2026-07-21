import { ref, computed } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { BookingService } from '@/services/booking.service'
import type { BookingListParams } from '@/services/booking.service'
import { MemberService } from '@/services/member.service'
import { UserService } from '@/services/user.service'
import { BranchService } from '@/services/branch.service'

export function useBookings() {
  const queryClient = useQueryClient()

  const search = ref('')
  const status = ref<string | undefined>(undefined)
  const branchId = ref<string | undefined>(undefined)
  const memberId = ref<string | undefined>(undefined)
  const coachId = ref<string | undefined>(undefined)
  const date = ref<string | undefined>(undefined)
  const page = ref(1)

  const queryParams = computed<BookingListParams>(() => ({
    search: search.value || undefined,
    status: status.value || undefined,
    branch_id: branchId.value || undefined,
    member_id: memberId.value || undefined,
    coach_id: coachId.value || undefined,
    date: date.value || undefined,
    sort_by: 'created_at',
    sort_order: 'desc',
    per_page: 10,
    page: page.value,
  }))

  const { data, isLoading, isError, refetch } = useQuery({
    queryKey: ['bookings', queryParams],
    queryFn: () => BookingService.list(queryParams.value),
  })

  // Load dropdown lists for the dialog filters
  const membersQuery = useQuery({
    queryKey: ['members', 'activeDropdownList'],
    queryFn: () => MemberService.list({ per_page: 100, status: 'active' }),
  })

  const coachesQuery = useQuery({
    queryKey: ['users', 'coachesDropdownList'],
    queryFn: () => UserService.list({ role: 'coach', per_page: 100 }),
  })

  const branchesQuery = useQuery({
    queryKey: ['branches', 'activeList'],
    queryFn: () => BranchService.list({ per_page: 100, status: 'active' }),
  })

  // Mutations
  const createMutation = useMutation({
    mutationFn: (payload: { member_id: string; coach_id: string; coach_schedule_id: string; notes?: string }) =>
      BookingService.create(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['bookings'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      queryClient.invalidateQueries({ queryKey: ['slots'] })
    },
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: { notes?: string } }) =>
      BookingService.update(id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['bookings'] })
    },
  })

  const deleteMutation = useMutation({
    mutationFn: (id: string) => BookingService.delete(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['bookings'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      queryClient.invalidateQueries({ queryKey: ['slots'] })
    },
  })

  const confirmMutation = useMutation({
    mutationFn: (id: string) => BookingService.confirm(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['bookings'] })
    },
  })

  const checkinMutation = useMutation({
    mutationFn: (id: string) => BookingService.checkin(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['bookings'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  const completeMutation = useMutation({
    mutationFn: (id: string) => BookingService.complete(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['bookings'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  const cancelMutation = useMutation({
    mutationFn: (id: string) => BookingService.cancel(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['bookings'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      queryClient.invalidateQueries({ queryKey: ['slots'] })
    },
  })

  const noShowMutation = useMutation({
    mutationFn: (id: string) => BookingService.noShow(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['bookings'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  return {
    bookings: computed(() => data.value?.data || []),
    meta: computed(() => data.value?.meta),
    members: computed(() => membersQuery.data.value?.data || []),
    coaches: computed(() => coachesQuery.data.value?.data || []),
    branches: computed(() => branchesQuery.data.value?.data || []),
    isLoading,
    isError,
    search,
    status,
    branchId,
    memberId,
    coachId,
    date,
    page,
    refetch,

    createBooking: createMutation.mutateAsync,
    isCreating: createMutation.isPending,

    updateBooking: updateMutation.mutateAsync,
    isUpdating: updateMutation.isPending,

    deleteBooking: deleteMutation.mutateAsync,
    isDeleting: deleteMutation.isPending,

    confirmBooking: confirmMutation.mutateAsync,
    isConfirming: confirmMutation.isPending,

    checkinBooking: checkinMutation.mutateAsync,
    isCheckingIn: checkinMutation.isPending,

    completeBooking: completeMutation.mutateAsync,
    isCompleting: completeMutation.isPending,

    cancelBooking: cancelMutation.mutateAsync,
    isCancelling: cancelMutation.isPending,

    noShowBooking: noShowMutation.mutateAsync,
    isNoShowing: noShowMutation.isPending,
  }
}
