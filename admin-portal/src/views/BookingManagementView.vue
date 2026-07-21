<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { useBookings } from '@/composables/useBookings'
import { ScheduleService } from '@/services/schedule.service'
import { BookingService } from '@/services/booking.service'
import { useToastStore } from '@/stores/toast'
import AdminLayout from '@/layouts/AdminLayout.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import FilterBar from '@/components/ui/FilterBar.vue'
import SearchInput from '@/components/ui/SearchInput.vue'
import DataTable from '@/components/ui/DataTable.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import AppPagination from '@/components/ui/AppPagination.vue'
import Dialog from '@/components/ui/Dialog.vue'
import Button from '@/components/ui/Button.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import SectionTitle from '@/components/ui/SectionTitle.vue'
import {
  Plus,
  Calendar,
  Clock,
  User,
  Info,
  X,
  Trash2,
  Sparkles,
  CheckSquare
} from 'lucide-vue-next'

const {
  bookings,
  meta,
  members,
  coaches,
  branches,
  isLoading,
  search,
  status,
  branchId,
  date,
  page,
  createBooking,
  isCreating,
  updateBooking,
  deleteBooking,
  isDeleting,
  confirmBooking,
  checkinBooking,
  completeBooking,
  cancelBooking,
  noShowBooking
} = useBookings()

const toast = useToastStore()

// Dialog and Drawer States
const isCreateOpen = ref(false)
const isDrawerOpen = ref(false)
const isDetailsLoading = ref(false)
const selectedBooking = ref<any | null>(null)

// Confirmation dialog states
const isConfirmActionOpen = ref(false)
const confirmActionTitle = ref('')
const confirmActionMessage = ref('')
const confirmActionType = ref<'cancel' | 'no-show' | 'delete' | null>(null)
const isPerformingAction = ref(false)

// Creation Form state
const formMemberId = ref('')
const formCoachId = ref('')
const formDate = ref(new Date().toISOString().split('T')[0])
const formCoachScheduleId = ref('')
const formNotes = ref('')
const formErrors = ref<Record<string, string>>({})

// Drawer states
const drawerNotesVal = ref('')
const isSavingNotes = ref(false)

// Available slots query for creation
const availableSlotsQuery = useQuery({
  queryKey: ['available-slots-booking', formCoachId, formDate],
  queryFn: () => ScheduleService.getAvailableSlots(formCoachId.value, formDate.value),
  enabled: computed(() => !!formCoachId.value && !!formDate.value),
})

const availableSlots = computed(() => availableSlotsQuery.data.value?.data || [])

// Watch inputs to clear schedule
watch([formCoachId, formDate], () => {
  formCoachScheduleId.value = ''
})

const openCreateModal = () => {
  formMemberId.value = members.value[0]?.id || ''
  formCoachId.value = coaches.value[0]?.id || ''
  formDate.value = new Date().toISOString().split('T')[0]
  formCoachScheduleId.value = ''
  formNotes.value = ''
  formErrors.value = {}
  isCreateOpen.value = true
}

const handleSaveBooking = async () => {
  formErrors.value = {}
  
  if (!formMemberId.value) formErrors.value.member_id = 'Member selection is required'
  if (!formCoachId.value) formErrors.value.coach_id = 'Coach selection is required'
  if (!formCoachScheduleId.value) formErrors.value.coach_schedule_id = 'Time slot is required'

  if (Object.keys(formErrors.value).length > 0) return

  try {
    const payload = {
      member_id: formMemberId.value,
      coach_id: formCoachId.value,
      coach_schedule_id: formCoachScheduleId.value,
      notes: formNotes.value || undefined,
    }
    await createBooking(payload)
    toast.success('Session booking created successfully!')
    isCreateOpen.value = false
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      const apiErrors = err.response.data.errors
      Object.keys(apiErrors).forEach((key) => {
        formErrors.value[key] = apiErrors[key][0]
      })
      toast.error('Validation failed. Please review fields.')
    } else {
      toast.error(err.response?.data?.message || 'Failed to create booking')
    }
  }
}

const openDrawer = async (booking: any) => {
  isDrawerOpen.value = true
  isDetailsLoading.value = true
  selectedBooking.value = null
  
  try {
    const res = await BookingService.get(booking.id)
    selectedBooking.value = res.data
    drawerNotesVal.value = res.data.notes || ''
  } catch (err: any) {
    toast.error('Failed to load booking details.')
    isDrawerOpen.value = false
  } finally {
    isDetailsLoading.value = false
  }
}

const closeDrawer = () => {
  isDrawerOpen.value = false
  selectedBooking.value = null
}

const handleSaveNotes = async () => {
  if (!selectedBooking.value) return
  isSavingNotes.value = true
  try {
    await updateBooking({
      id: selectedBooking.value.id,
      payload: { notes: drawerNotesVal.value }
    })
    selectedBooking.value.notes = drawerNotesVal.value
    toast.success('Booking notes updated successfully!')
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to update notes.')
  } finally {
    isSavingNotes.value = false
  }
}

const promptConfirmAction = (action: 'cancel' | 'no-show' | 'delete') => {
  confirmActionType.value = action
  if (action === 'cancel') {
    confirmActionTitle.value = 'Cancel Booking'
    confirmActionMessage.value = 'Are you sure you want to cancel this booking? This will set status to Cancelled.'
  } else if (action === 'no-show') {
    confirmActionTitle.value = 'Mark as No-Show'
    confirmActionMessage.value = 'Are you sure you want to mark this member as a No-Show for this scheduled session?'
  } else if (action === 'delete') {
    confirmActionTitle.value = 'Delete Booking'
    confirmActionMessage.value = 'Are you sure you want to permanently delete this booking? (This is a soft delete)'
  }
  isConfirmActionOpen.value = true
}

const executeAction = async () => {
  if (!selectedBooking.value || !confirmActionType.value) return
  const id = selectedBooking.value.id
  isPerformingAction.value = true
  
  try {
    let updated: any
    if (confirmActionType.value === 'cancel') {
      updated = await cancelBooking(id)
      toast.success('Booking cancelled successfully!')
    } else if (confirmActionType.value === 'no-show') {
      updated = await noShowBooking(id)
      toast.success('Booking marked as No-Show.')
    } else if (confirmActionType.value === 'delete') {
      await deleteBooking(id)
      toast.success('Booking soft-deleted successfully!')
      isConfirmActionOpen.value = false
      closeDrawer()
      return
    }
    
    selectedBooking.value = updated.data
    drawerNotesVal.value = updated.data.notes || ''
    isConfirmActionOpen.value = false
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to update booking status.')
  } finally {
    isPerformingAction.value = false
    confirmActionType.value = null
  }
}

const triggerStatusTransitionDirect = async (action: 'confirm' | 'checkin' | 'complete') => {
  if (!selectedBooking.value) return
  const id = selectedBooking.value.id
  
  try {
    let updated: any
    if (action === 'confirm') {
      updated = await confirmBooking(id)
      toast.success('Booking confirmed successfully!')
    } else if (action === 'checkin') {
      updated = await checkinBooking(id)
      toast.success('Member checked in successfully!')
    } else if (action === 'complete') {
      updated = await completeBooking(id)
      toast.success('Training session completed successfully!')
    }
    
    selectedBooking.value = updated.data
    drawerNotesVal.value = updated.data.notes || ''
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to perform booking status change.')
  }
}

const breadcrumbs = [
  { label: 'Scheduling & Ops', to: { name: 'Dashboard' } },
  { label: 'Bookings' }
]

const columns = [
  { key: 'member', label: 'Member' },
  { key: 'coach', label: 'Coach' },
  { key: 'schedule', label: 'Schedule Date & Slot' },
  { key: 'status', label: 'Status', align: 'center' as const },
  { key: 'notes', label: 'Notes Preview' },
  { key: 'actions', label: 'Actions', align: 'right' as const }
]
</script>

<template>
  <AdminLayout>
    <div class="space-y-4 font-sans">
      <PageHeader
        title="Bookings"
        subtitle="Manage session bookings, track member attendance check-ins, and schedule personal training."
        :breadcrumbs="breadcrumbs"
      >
        <template #actions>
          <Button @click="openCreateModal" class="h-9">
            <Plus class="h-4 w-4 mr-2" /> New Booking
          </Button>
        </template>
      </PageHeader>

      <!-- Filter bar inputs -->
      <FilterBar :hasActiveFilters="!!search || !!status || !!branchId || !!date" @clear="search = ''; status = undefined; branchId = undefined; date = undefined">
        <SearchInput v-model="search" placeholder="Search member or coach..." />

        <select
          v-model="status"
          class="h-9 rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
        >
          <option :value="undefined">All Statuses</option>
          <option value="pending">Pending</option>
          <option value="confirmed">Confirmed</option>
          <option value="checked_in">Checked In</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
          <option value="no_show">No Show</option>
        </select>

        <select
          v-model="branchId"
          class="h-9 rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
        >
          <option :value="undefined">All Branches</option>
          <option v-for="branch in branches" :key="branch.id" :value="branch.id">
            {{ branch.name }}
          </option>
        </select>

        <input
          v-model="date"
          type="date"
          class="h-9 rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
        />
      </FilterBar>

      <!-- Premium DataTable -->
      <DataTable
        :columns="columns"
        :items="bookings"
        :isLoading="isLoading"
        :searchQuery="search"
        emptyTitle="No Bookings Found"
        emptyDescription="We couldn't find any session bookings matching your filters."
        @rowClick="openDrawer"
      >
        <!-- Custom member details cell -->
        <template #cell(member)="{ item }">
          <div class="font-semibold text-zinc-900 group-hover:text-zinc-950 transition-colors">
            {{ item.member_snapshot?.full_name || item.member?.full_name || 'N/A' }}
          </div>
          <div class="text-xs text-zinc-400 font-mono mt-0.5">
            {{ item.member_snapshot?.member_code || item.member?.member_code || 'N/A' }}
          </div>
        </template>

        <!-- Custom coach details cell -->
        <template #cell(coach)="{ item }">
          <span class="text-xs font-semibold text-zinc-650">{{ item.coach_snapshot?.name || item.coach?.name || 'N/A' }}</span>
        </template>

        <!-- Custom schedule cell -->
        <template #cell(schedule)="{ item }">
          <div class="flex items-center space-x-1.5 text-xs font-semibold text-zinc-900">
            <Calendar class="h-3.5 w-3.5 text-zinc-400 shrink-0" />
            <span>{{ item.booking_date }}</span>
          </div>
          <div class="flex items-center space-x-1.5 text-xs text-zinc-450 font-semibold mt-1">
            <Clock class="h-3.5 w-3.5 text-zinc-350 shrink-0" />
            <span>{{ item.schedule?.start_time?.substring(0, 5) || 'N/A' }} - {{ item.schedule?.end_time?.substring(0, 5) || 'N/A' }}</span>
          </div>
        </template>

        <!-- Custom status badge cell -->
        <template #cell(status)="{ value }">
          <StatusBadge :status="value" />
        </template>

        <!-- Custom notes preview cell -->
        <template #cell(notes)="{ value }">
          <span class="text-xs text-zinc-400 italic">{{ value || '-' }}</span>
        </template>

        <!-- Actions details button cell -->
        <template #cell(actions)="{ item }">
          <div @click.stop class="inline-flex justify-end">
            <Button
              size="sm"
              variant="outline"
              @click="openDrawer(item)"
              class="h-8 text-xs font-bold transition-all px-2.5"
            >
              Details
            </Button>
          </div>
        </template>
      </DataTable>

      <!-- Pagination -->
      <AppPagination
        v-model:page="page"
        :lastPage="meta?.last_page || 1"
        :total="meta?.total || 0"
      />

      <!-- Create Booking Dialog -->
      <Dialog :isOpen="isCreateOpen" title="New Session Booking" @close="isCreateOpen = false" size="md">
        <form @submit.prevent="handleSaveBooking" class="space-y-4 font-sans">
          <SectionTitle title="Client & Coach Selection" description="Select the training client, coach profile, and scheduled date." />

          <!-- Member Select -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Select Member</label>
            <select
              v-model="formMemberId"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option value="" disabled>Select active member</option>
              <option v-for="m in members" :key="m.id" :value="m.id">
                {{ m.full_name }} ({{ m.member_code }})
              </option>
            </select>
            <p v-if="formErrors.member_id" class="text-xs text-rose-500 font-semibold">{{ formErrors.member_id }}</p>
          </div>

          <!-- Coach Select -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Select Coach</label>
            <select
              v-model="formCoachId"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option value="" disabled>Select coach</option>
              <option v-for="c in coaches" :key="c.id" :value="c.id">
                {{ c.name }} ({{ c.email }})
              </option>
            </select>
            <p v-if="formErrors.coach_id" class="text-xs text-rose-500 font-semibold">{{ formErrors.coach_id }}</p>
          </div>

          <!-- Booking Date Input -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Booking Date</label>
            <input
              v-model="formDate"
              type="date"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            />
          </div>

          <SectionTitle title="Timeline Registration" description="Select a vacant slot from the coach's calendar and add logs." />

          <!-- Coach Schedule Slots select -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Available Time Slots</label>
            <select
              v-model="formCoachScheduleId"
              :disabled="availableSlotsQuery.isLoading.value || availableSlots.length === 0"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 disabled:bg-zinc-50 disabled:text-zinc-400 text-zinc-700"
            >
              <option v-if="availableSlotsQuery.isLoading.value" value="">Loading available slots...</option>
              <option v-else-if="availableSlots.length === 0" value="">No schedules registered on this date</option>
              <option v-else value="" disabled>Select time slot</option>
              
              <option v-for="slot in availableSlots" :key="slot.id" :value="slot.id">
                {{ slot.start_time?.substring(0, 5) || '00:00' }} - {{ slot.end_time?.substring(0, 5) || '00:00' }}
              </option>
            </select>
            <p v-if="formErrors.coach_schedule_id" class="text-xs text-rose-500 font-semibold">{{ formErrors.coach_schedule_id }}</p>
          </div>

          <!-- Notes Textarea -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Notes (Optional)</label>
            <textarea
              v-model="formNotes"
              rows="2.5"
              placeholder="Provide special instructions or booking details..."
              class="flex w-full rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 focus:ring-1"
            ></textarea>
          </div>
        </form>

        <template #footer>
          <Button variant="outline" @click="isCreateOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleSaveBooking" :loading="isCreating">Book Session</Button>
        </template>
      </Dialog>

      <!-- Polished Slide-over Drawer for Booking Details -->
      <div v-if="isDrawerOpen" class="fixed inset-0 z-50 overflow-hidden" aria-labelledby="slide-over-title" role="dialog" aria-modal="true">
        <div class="absolute inset-0 overflow-hidden">
          <!-- Backdrop overlay -->
          <div
            class="absolute inset-0 bg-zinc-900/40 backdrop-blur-xs transition-opacity duration-300"
            @click="closeDrawer"
          />

          <!-- Drawer panel wrapper -->
          <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10">
            <div class="pointer-events-auto w-screen max-w-md transform bg-white shadow-xl transition-all duration-300 ease-in-out border-l border-zinc-200 flex flex-col h-full select-none font-sans">
              <!-- Header -->
              <div class="bg-zinc-50 border-b border-zinc-200 px-6 py-5 flex items-center justify-between">
                <div>
                  <h2 class="text-base font-bold text-zinc-900 font-display" id="slide-over-title">Booking details</h2>
                  <p class="text-[10px] text-zinc-400 font-mono mt-0.5 tracking-wider">ID: {{ selectedBooking?.id }}</p>
                </div>
                <button @click="closeDrawer" class="rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors focus:outline-hidden cursor-pointer p-1">
                  <X class="h-5 w-5" />
                </button>
              </div>

              <!-- Drawer Scrollable Body -->
              <div class="relative flex-1 overflow-y-auto px-6 py-6 space-y-6">
                <div v-if="isDetailsLoading" class="space-y-4 animate-pulse">
                  <div class="h-14 bg-zinc-100 rounded-lg"></div>
                  <div class="h-28 bg-zinc-100 rounded-lg"></div>
                  <div class="h-24 bg-zinc-100 rounded-lg"></div>
                  <div class="h-28 bg-zinc-100 rounded-lg"></div>
                </div>

                <div v-else-if="selectedBooking" class="space-y-6">
                  <!-- Lifecycle State Pill -->
                  <div class="flex items-center justify-between p-3.5 bg-zinc-50 border border-zinc-200 rounded-xl shadow-xs">
                    <span class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Status State</span>
                    <StatusBadge :status="selectedBooking.status || 'pending'" />
                  </div>

                  <!-- Member Snapshot Block -->
                  <div class="space-y-2">
                    <h3 class="text-xs font-bold text-zinc-400 uppercase tracking-wider flex items-center gap-1.5 font-display">
                      <User class="h-4 w-4" /> Client snapshot
                    </h3>
                    <div class="p-4 border border-zinc-200 rounded-xl bg-zinc-50/50 space-y-3">
                      <div>
                        <div class="font-bold text-zinc-900 text-sm">
                          {{ selectedBooking.member_snapshot?.full_name || selectedBooking.member?.full_name }}
                        </div>
                        <div class="text-[10px] font-mono text-zinc-500 mt-0.5">
                          MEMBER CODE: <span class="bg-zinc-100 px-1 py-0.5 border border-zinc-200 rounded font-semibold">{{ selectedBooking.member_snapshot?.member_code || selectedBooking.member?.member_code }}</span>
                        </div>
                      </div>
                      <div class="grid grid-cols-2 gap-3 text-xs pt-2.5 border-t border-zinc-200/50 text-zinc-650">
                        <div>
                          <p class="font-bold text-zinc-400 uppercase tracking-wide text-[9px]">Phone</p>
                          <p class="font-semibold text-zinc-800 mt-0.5">
                            {{ selectedBooking.member_snapshot?.phone || selectedBooking.member?.phone }}
                          </p>
                        </div>
                        <div>
                          <p class="font-bold text-zinc-400 uppercase tracking-wide text-[9px]">Email</p>
                          <p class="font-semibold text-zinc-800 mt-0.5 truncate" :title="selectedBooking.member_snapshot?.email">
                            {{ selectedBooking.member_snapshot?.email || selectedBooking.member?.email || '-' }}
                          </p>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Coach Snapshot Block -->
                  <div class="space-y-2">
                    <h3 class="text-xs font-bold text-zinc-400 uppercase tracking-wider flex items-center gap-1.5 font-display">
                      <Sparkles class="h-4 w-4" /> Assigned coach
                    </h3>
                    <div class="p-4 border border-zinc-200 rounded-xl bg-zinc-50/50 space-y-3">
                      <div>
                        <div class="font-bold text-zinc-900 text-sm">
                          {{ selectedBooking.coach_snapshot?.name || selectedBooking.coach?.name }}
                        </div>
                        <div class="text-[10px] text-zinc-450 font-mono mt-0.5">
                          EMPLOYEE CODE: <span class="bg-zinc-100 px-1 py-0.5 border border-zinc-200 rounded font-semibold">{{ selectedBooking.coach_snapshot?.employee_code || 'N/A' }}</span>
                        </div>
                      </div>
                      <div class="grid grid-cols-2 gap-3 text-xs pt-2.5 border-t border-zinc-200/50 text-zinc-650">
                        <div>
                          <p class="font-bold text-zinc-400 uppercase tracking-wide text-[9px]">Email</p>
                          <p class="font-semibold text-zinc-800 mt-0.5 truncate">
                            {{ selectedBooking.coach_snapshot?.email || selectedBooking.coach?.email || '-' }}
                          </p>
                        </div>
                        <div>
                          <p class="font-bold text-zinc-400 uppercase tracking-wide text-[9px]">Branch</p>
                          <p class="font-semibold text-zinc-800 mt-0.5 truncate">
                            {{ branches.find(b => b.id === (selectedBooking.member?.branch_id || selectedBooking.coach?.branch_id))?.name || 'Central' }}
                          </p>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Membership Snapshot Block -->
                  <div class="space-y-2">
                    <h3 class="text-xs font-bold text-zinc-400 uppercase tracking-wider flex items-center gap-1.5 font-display">
                      <CheckSquare class="h-4 w-4" /> Membership snapshot
                    </h3>
                    <div class="p-4 border border-zinc-200 rounded-xl bg-zinc-50/50 space-y-3">
                      <div>
                        <div class="font-bold text-zinc-900 text-sm">
                          {{ selectedBooking.membership_snapshot?.plan_name || 'PT Package Contract' }}
                        </div>
                        <div class="text-[10px] text-zinc-450 font-mono mt-0.5">
                          CONTRACT #: <span class="bg-zinc-100 px-1 py-0.5 border border-zinc-200 rounded font-semibold">{{ selectedBooking.membership_snapshot?.contract_number || 'N/A' }}</span>
                        </div>
                      </div>
                      <div class="grid grid-cols-3 gap-3 text-xs pt-2.5 border-t border-zinc-200/50 text-zinc-650">
                        <div>
                          <p class="font-bold text-zinc-400 uppercase tracking-wide text-[9px]">Paid</p>
                          <p class="font-bold text-zinc-900 mt-0.5">
                            ${{ Number(selectedBooking.membership_snapshot?.price_paid || 0).toFixed(2) }}
                          </p>
                        </div>
                        <div>
                          <p class="font-bold text-zinc-400 uppercase tracking-wide text-[9px]">Remaining</p>
                          <p class="font-semibold text-zinc-800 mt-0.5">
                            {{ selectedBooking.membership_snapshot?.remaining_sessions !== null ? `${selectedBooking.membership_snapshot?.remaining_sessions} S` : 'Unlimited' }}
                          </p>
                        </div>
                        <div>
                          <p class="font-bold text-zinc-400 uppercase tracking-wide text-[9px]">Expires</p>
                          <p class="font-semibold text-zinc-800 mt-0.5 truncate">
                            {{ selectedBooking.membership_snapshot?.end_date || 'N/A' }}
                          </p>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Schedule details -->
                  <div class="space-y-2">
                    <h3 class="text-xs font-bold text-zinc-400 uppercase tracking-wider flex items-center gap-1.5 font-display">
                      <Clock class="h-4 w-4" /> Schedule slot
                    </h3>
                    <div class="p-3.5 border border-zinc-200 rounded-xl bg-zinc-50/50 flex justify-between items-center text-sm font-bold text-zinc-800">
                      <div class="flex items-center space-x-2">
                        <Calendar class="h-4 w-4 text-zinc-400 shrink-0" />
                        <span>{{ selectedBooking.booking_date }}</span>
                      </div>
                      <div class="flex items-center space-x-2 text-zinc-600">
                        <Clock class="h-4 w-4 text-zinc-400 shrink-0" />
                        <span>{{ selectedBooking.schedule?.start_time?.substring(0, 5) }} - {{ selectedBooking.schedule?.end_time?.substring(0, 5) }}</span>
                      </div>
                    </div>
                  </div>

                  <!-- Booking notes -->
                  <div class="space-y-2">
                    <h3 class="text-xs font-bold text-zinc-400 uppercase tracking-wider flex items-center gap-1.5 font-display">
                      <Info class="h-4 w-4" /> Booking logs & notes
                    </h3>
                    <div class="space-y-2">
                      <textarea
                        v-model="drawerNotesVal"
                        rows="2.5"
                        placeholder="Add scheduling notes or trainer comments..."
                        class="flex w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
                      ></textarea>
                      <div class="flex justify-end">
                        <Button
                          @click="handleSaveNotes"
                          :loading="isSavingNotes"
                          class="h-8 text-xs font-bold shadow-xs px-3"
                        >
                          Save Notes
                        </Button>
                      </div>
                    </div>
                  </div>

                  <!-- Audit Timeline -->
                  <div class="space-y-2">
                    <h3 class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Audit logs</h3>
                    <div class="p-4 border border-zinc-200 rounded-xl bg-zinc-50/50 text-xs space-y-2.5 font-semibold text-zinc-600 select-none">
                      <div class="flex justify-between items-center">
                        <span class="text-zinc-400">Created At</span>
                        <span class="font-mono text-zinc-800">{{ selectedBooking.created_at ? new Date(selectedBooking.created_at).toLocaleString() : '-' }}</span>
                      </div>
                      <div class="flex justify-between items-center">
                        <span class="text-zinc-400">Confirmed At</span>
                        <span class="font-mono text-zinc-800">{{ selectedBooking.confirmed_at ? new Date(selectedBooking.confirmed_at).toLocaleString() : '-' }}</span>
                      </div>
                      <div class="flex justify-between items-center">
                        <span class="text-zinc-400">Checked In At</span>
                        <span class="font-mono text-zinc-800">{{ selectedBooking.checked_in_at ? new Date(selectedBooking.checked_in_at).toLocaleString() : '-' }}</span>
                      </div>
                      <div class="flex justify-between items-center">
                        <span class="text-zinc-400">Completed At</span>
                        <span class="font-mono text-zinc-800">{{ selectedBooking.completed_at ? new Date(selectedBooking.completed_at).toLocaleString() : '-' }}</span>
                      </div>
                      <div class="flex justify-between items-center">
                        <span class="text-zinc-400">Cancelled At</span>
                        <span class="font-mono text-zinc-800">{{ selectedBooking.cancelled_at ? new Date(selectedBooking.cancelled_at).toLocaleString() : '-' }}</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Drawer Footer Actions -->
              <div v-if="selectedBooking" class="border-t border-zinc-200 bg-zinc-50 px-6 py-4 flex flex-wrap gap-2 justify-between items-center shadow-xs">
                <!-- Delete Button -->
                <div>
                  <button
                    v-if="selectedBooking.status !== 'completed'"
                    @click="promptConfirmAction('delete')"
                    :disabled="isDeleting"
                    class="p-2 border border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100 hover:text-rose-700 rounded-lg transition-colors cursor-pointer disabled:opacity-50 shadow-xs shrink-0"
                    title="Delete Session Booking"
                  >
                    <Trash2 class="h-4.5 w-4.5" />
                  </button>
                </div>

                <!-- Life cycle triggers -->
                <div class="flex items-center gap-1.5">
                  <!-- Confirm (Show if pending) -->
                  <Button
                    v-if="selectedBooking.status === 'pending'"
                    @click="triggerStatusTransitionDirect('confirm')"
                    class="h-8.5 px-3.5 text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white"
                  >
                    Confirm Booking
                  </Button>
                  
                  <!-- Check-in (Show if confirmed) -->
                  <Button
                    v-if="selectedBooking.status === 'confirmed'"
                    @click="triggerStatusTransitionDirect('checkin')"
                    class="h-8.5 px-3.5 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white"
                  >
                    Check In Client
                  </Button>

                  <!-- Complete (Show if checked_in) -->
                  <Button
                    v-if="selectedBooking.status === 'checked_in'"
                    @click="triggerStatusTransitionDirect('complete')"
                    class="h-8.5 px-3.5 text-xs font-bold bg-green-800 hover:bg-green-950 text-white animate-pulse"
                  >
                    Complete Session
                  </Button>

                  <!-- Cancel (Show if pending or confirmed) -->
                  <Button
                    v-if="['pending', 'confirmed'].includes(selectedBooking.status)"
                    @click="promptConfirmAction('cancel')"
                    variant="outline"
                    class="h-8.5 px-3.5 text-xs font-bold text-zinc-700 hover:bg-zinc-100"
                  >
                    Cancel
                  </Button>

                  <!-- No Show (Show if pending or confirmed) -->
                  <Button
                    v-if="['pending', 'confirmed'].includes(selectedBooking.status)"
                    @click="promptConfirmAction('no-show')"
                    variant="outline"
                    class="h-8.5 px-3.5 text-xs font-bold text-rose-700 border-rose-200 bg-rose-50 hover:bg-rose-100 shrink-0"
                  >
                    No Show
                  </Button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Action Confirmation Dialog -->
      <ConfirmDialog
        :isOpen="isConfirmActionOpen"
        :title="confirmActionTitle"
        :message="confirmActionMessage"
        confirmText="Confirm"
        :variant="confirmActionType === 'delete' || confirmActionType === 'cancel' ? 'destructive' : 'primary'"
        :loading="isPerformingAction"
        @confirm="executeAction"
        @close="isConfirmActionOpen = false"
      />
    </div>
  </AdminLayout>
</template>
