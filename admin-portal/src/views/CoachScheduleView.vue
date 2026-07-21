<script setup lang="ts">
import { ref, watch, computed } from 'vue'
import { useSchedules } from '@/composables/useSchedules'
import { useBookings } from '@/composables/useBookings'
import { BookingService } from '@/services/booking.service'
import { useToastStore } from '@/stores/toast'
import AdminLayout from '@/layouts/AdminLayout.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import Dialog from '@/components/ui/Dialog.vue'
import Input from '@/components/ui/Input.vue'
import Button from '@/components/ui/Button.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import SectionTitle from '@/components/ui/SectionTitle.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import FullCalendar from '@fullcalendar/vue3'
import dayGridPlugin from '@fullcalendar/daygrid'
import timeGridPlugin from '@fullcalendar/timegrid'
import interactionPlugin from '@fullcalendar/interaction'
import {
  Trash2,
  Calendar,
  Clock,
  User,
  Info,
  X,
  Sparkles,
  RefreshCw,
  CheckSquare
} from 'lucide-vue-next'

const {
  coaches,
  selectedCoachId,
  isLoadingCoaches,
  registerSlots,
  isRegistering,
  deleteSlot,
  fetchCoachSlots,
} = useSchedules()

const {
  members,
  branches,
  createBooking,
  isCreating,
  updateBooking,
  confirmBooking,
  checkinBooking,
  completeBooking,
  cancelBooking,
  noShowBooking,
  deleteBooking,
  isDeleting
} = useBookings()

const toast = useToastStore()

// Calendar events state
const calendarEvents = ref<any[]>([])
const visibleDates = ref<string[]>([])
const isFetchingEvents = ref(false)

// Dialog & Drawer States
const isCreateOpen = ref(false)
const isDrawerOpen = ref(false)
const isDetailsLoading = ref(false)
const selectedBooking = ref<any | null>(null)
const drawerNotesVal = ref('')
const isSavingNotes = ref(false)

// Confirmation dialog states
const isConfirmActionOpen = ref(false)
const confirmActionTitle = ref('')
const confirmActionMessage = ref('')
const confirmActionType = ref<'cancel' | 'no-show' | 'delete' | 'delete-slot' | null>(null)
const isPerformingAction = ref(false)

// Form pre-fill states
const isPreFilledFlow = ref(false)
const preFilledSlot = ref<any | null>(null)

// Form fields
const scheduleDate = ref('')
const startTime = ref('08:00')
const endTime = ref('09:00')
const formError = ref('')

const formMemberId = ref('')
const formNotes = ref('')
const formErrors = ref<Record<string, string>>({})

// Floating hover card state
const hoverState = ref<{
  visible: boolean
  x: number
  y: number
  title: string
  type: string
  details: string
}>({
  visible: false,
  x: 0,
  y: 0,
  title: '',
  type: '',
  details: ''
})

// Set default coach once loaded
watch(coaches, (newCoaches) => {
  if (newCoaches.length > 0 && !selectedCoachId.value) {
    selectedCoachId.value = newCoaches[0].id || ''
  }
})

// Trigger reload when coach selection changes
watch(selectedCoachId, () => {
  reloadEvents()
})

const reloadEvents = async () => {
  if (!selectedCoachId.value || visibleDates.value.length === 0) return
  isFetchingEvents.value = true
  try {
    const slots = await fetchCoachSlots(selectedCoachId.value, visibleDates.value)
    
    const bookingsRes = await BookingService.list({
      coach_id: selectedCoachId.value,
      per_page: 100
    })
    const bookingsList = bookingsRes.data || []

    calendarEvents.value = slots.map((slot) => {
      const startIso = `${slot.schedule_date}T${slot.start_time}`
      const endIso = `${slot.schedule_date}T${slot.end_time}`

      const booking = bookingsList.find(b => b.coach_schedule_id === slot.id && b.status !== 'cancelled')

      if (booking) {
        let bg = '#fef3c7', border = '#f59e0b', text = '#78350f'
        if (booking.status === 'confirmed') {
          bg = '#dbeafe'; border = '#3b82f6'; text = '#1e3a8a'
        } else if (booking.status === 'checked_in') {
          bg = '#d1fae5'; border = '#10b981'; text = '#064e3b'
        } else if (booking.status === 'completed') {
          bg = '#bbf7d0'; border = '#22c55e'; text = '#14532d'
        } else if (booking.status === 'no_show') {
          bg = '#ffe4e6'; border = '#f43f5e'; text = '#881337'
        }

        return {
          id: slot.id,
          title: `Booking: ${booking.member_snapshot?.full_name || booking.member?.full_name || 'Member'}`,
          start: startIso,
          end: endIso,
          backgroundColor: bg,
          borderColor: border,
          textColor: text,
          extendedProps: {
            type: 'booking',
            booking: booking,
            slot: slot
          }
        }
      } else {
        return {
          id: slot.id,
          title: 'Available Slot',
          start: startIso,
          end: endIso,
          backgroundColor: '#e4e4e7',
          borderColor: '#d4d4d8',
          textColor: '#18181b',
          extendedProps: {
            type: 'slot',
            slot: slot
          }
        }
      }
    })
  } catch (e) {
    console.error(e)
    toast.error('Failed to load timeline slots.')
  } finally {
    isFetchingEvents.value = false
  }
}

const getDatesInRange = (startDate: Date, endDate: Date): string[] => {
  const dates: string[] = []
  const curr = new Date(startDate.getTime())
  curr.setHours(12, 0, 0, 0)
  const end = new Date(endDate.getTime())
  end.setHours(12, 0, 0, 0)
  
  while (curr <= end) {
    dates.push(curr.toISOString().split('T')[0])
    curr.setDate(curr.getDate() + 1)
  }
  return dates
}

const handleDatesSet = (info: any) => {
  visibleDates.value = getDatesInRange(info.start, info.end)
  reloadEvents()
}

const handleDateClick = (arg: any) => {
  isPreFilledFlow.value = false
  preFilledSlot.value = null
  
  const clickedDate = arg.dateStr.split('T')[0]
  const clickedTime = arg.dateStr.includes('T') ? arg.dateStr.split('T')[1].substring(0, 5) : '08:00'
  
  const endHour = Number(clickedTime.split(':')[0]) + 1
  const endMin = clickedTime.split(':')[1]
  const formattedEndTime = `${String(endHour).padStart(2, '0')}:${endMin}`

  scheduleDate.value = clickedDate
  startTime.value = clickedTime
  endTime.value = formattedEndTime
  formError.value = ''
  isCreateOpen.value = true
}

const handleEventClick = async (info: any) => {
  const extProps = info.event.extendedProps
  hoverState.value.visible = false

  if (extProps.type === 'booking') {
    isDrawerOpen.value = true
    isDetailsLoading.value = true
    selectedBooking.value = null
    try {
      const res = await BookingService.get(extProps.booking.id)
      selectedBooking.value = res.data
      drawerNotesVal.value = res.data.notes || ''
    } catch (err: any) {
      toast.error('Failed to load booking details.')
      isDrawerOpen.value = false
    } finally {
      isDetailsLoading.value = false
    }
  } else if (extProps.type === 'slot') {
    const slot = extProps.slot
    preFilledSlot.value = slot
    isPreFilledFlow.value = true

    formMemberId.value = members.value[0]?.id || ''
    formNotes.value = ''
    formErrors.value = {}

    isCreateOpen.value = true
  }
}

// Hover handlers
const handleEventMouseEnter = (info: any) => {
  const rect = info.el.getBoundingClientRect()
  const extProps = info.event.extendedProps
  
  let detailsText = ''
  if (extProps.type === 'booking') {
    const b = extProps.booking
    detailsText = `Client: ${b.member_snapshot?.full_name || b.member?.full_name || 'N/A'}\nStatus: ${b.status?.toUpperCase().replace('_', ' ')}`
  } else {
    detailsText = 'Click to book a member session directly'
  }

  hoverState.value = {
    visible: true,
    x: rect.left + window.scrollX,
    y: rect.top + window.scrollY - 80,
    title: info.event.title,
    type: extProps.type,
    details: detailsText
  }
}

const handleEventMouseLeave = () => {
  hoverState.value.visible = false
}

const handleCreateSlotSubmit = async () => {
  formError.value = ''
  if (!selectedCoachId.value) {
    formError.value = 'Please select a coach first.'
    return
  }

  try {
    await registerSlots({
      coachId: selectedCoachId.value,
      slots: [
        {
          schedule_date: scheduleDate.value,
          start_time: startTime.value,
          end_time: endTime.value,
        },
      ],
    })
    isCreateOpen.value = false
    reloadEvents()
    toast.success('Schedule slot registered successfully!')
  } catch (err: any) {
    formError.value = err.response?.data?.message || 'Failed to register schedule slot.'
    toast.error('Failed to register schedule slot.')
  }
}

const promptConfirmAction = (action: 'cancel' | 'no-show' | 'delete' | 'delete-slot') => {
  confirmActionType.value = action
  if (action === 'cancel') {
    confirmActionTitle.value = 'Cancel Booking'
    confirmActionMessage.value = 'Are you sure you want to cancel this booking? This sets status to Cancelled.'
  } else if (action === 'no-show') {
    confirmActionTitle.value = 'Mark as No-Show'
    confirmActionMessage.value = 'Are you sure you want to mark this member as a No-Show for this scheduled session?'
  } else if (action === 'delete') {
    confirmActionTitle.value = 'Delete Booking'
    confirmActionMessage.value = 'Are you sure you want to permanently delete this booking? (This is a soft delete)'
  } else if (action === 'delete-slot') {
    confirmActionTitle.value = 'Delete Available Slot'
    confirmActionMessage.value = 'Are you sure you want to delete this available schedule slot?'
  }
  isConfirmActionOpen.value = true
}

const executeAction = async () => {
  if (!confirmActionType.value) return
  isPerformingAction.value = true
  
  try {
    if (confirmActionType.value === 'delete-slot') {
      if (preFilledSlot.value && selectedCoachId.value) {
        await deleteSlot({ coachId: selectedCoachId.value, slotId: preFilledSlot.value.id })
        toast.success('Schedule slot deleted successfully!')
        isCreateOpen.value = false
        reloadEvents()
      }
    } else if (selectedBooking.value) {
      const id = selectedBooking.value.id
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
        closeDrawer()
      }
      if (confirmActionType.value !== 'delete') {
        selectedBooking.value = updated.data
        drawerNotesVal.value = updated.data.notes || ''
      }
      reloadEvents()
    }
    isConfirmActionOpen.value = false
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to execute calendar action.')
  } finally {
    isPerformingAction.value = false
    confirmActionType.value = null
  }
}

const handleSaveBooking = async () => {
  formErrors.value = {}
  if (!formMemberId.value) {
    formErrors.value.member_id = 'Member is required'
    return
  }

  try {
    const payload = {
      member_id: formMemberId.value,
      coach_id: selectedCoachId.value,
      coach_schedule_id: preFilledSlot.value.id,
      notes: formNotes.value || undefined
    }
    await createBooking(payload)
    toast.success('Booking created successfully!')
    isCreateOpen.value = false
    reloadEvents()
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to book session.')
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
      toast.success('Session completed successfully!')
    }

    selectedBooking.value = updated.data
    drawerNotesVal.value = updated.data.notes || ''
    reloadEvents()
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to change booking status.')
  }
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
    toast.success('Notes updated successfully!')
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to update notes.')
  } finally {
    isSavingNotes.value = false
  }
}

const closeDrawer = () => {
  isDrawerOpen.value = false
  selectedBooking.value = null
}

const calendarOptions = computed(() => ({
  plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
  initialView: 'timeGridWeek',
  headerToolbar: {
    left: 'prev,next today',
    center: 'title',
    right: 'timeGridWeek,timeGridDay',
  },
  allDaySlot: false,
  slotMinTime: '06:00:00',
  slotMaxTime: '22:00:00',
  slotDuration: '00:30:00',
  selectable: true,
  selectMirror: true,
  dayMaxEvents: true,
  events: calendarEvents.value,
  datesSet: handleDatesSet,
  dateClick: handleDateClick,
  eventClick: handleEventClick,
  eventMouseEnter: handleEventMouseEnter,
  eventMouseLeave: handleEventMouseLeave,
}))

const breadcrumbs = [
  { label: 'Scheduling & Ops', to: { name: 'Dashboard' } },
  { label: 'Schedules' }
]
</script>

<template>
  <AdminLayout>
    <div class="space-y-4 font-sans select-none">
      <PageHeader
        title="Schedules"
        subtitle="Register trainer work slots and manage member session bookings directly on the calendar timeline."
        :breadcrumbs="breadcrumbs"
      />

      <!-- Top selectors -->
      <div class="flex items-center justify-between bg-white p-4 border border-zinc-200 rounded-xl shadow-premium flex-wrap gap-4">
        <div class="space-y-1.5">
          <label class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider block">
            Select Coach Timeline
          </label>
          <select
            v-model="selectedCoachId"
            class="h-9 w-64 rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            :disabled="isLoadingCoaches"
          >
            <option v-if="isLoadingCoaches" value="">Loading coaches...</option>
            <option v-else-if="coaches.length === 0" value="">No active coaches found</option>
            <option v-for="coach in coaches" :key="coach.id" :value="coach.id">
              {{ coach.user?.name }} ({{ coach.employee_code }})
            </option>
          </select>
        </div>
        
        <div class="flex items-center space-x-3">
          <div v-if="isFetchingEvents" class="text-xs text-zinc-400 animate-pulse font-semibold">
            Refreshing timeline slots...
          </div>
          <button @click="reloadEvents" class="p-2.5 rounded-lg border border-zinc-200 hover:bg-zinc-50 text-zinc-650 hover:text-zinc-900 transition-colors shadow-xs cursor-pointer">
            <RefreshCw class="h-4 w-4" />
          </button>
        </div>
      </div>

      <!-- Calendar Panel Card -->
      <div class="bg-white border border-zinc-200 rounded-xl p-6 shadow-premium relative">
        <FullCalendar :options="calendarOptions" />
      </div>

      <!-- Status Legend Indicator at bottom -->
      <div class="bg-white border border-zinc-200 rounded-xl p-4 shadow-premium">
        <div class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-2">Calendar status legend</div>
        <div class="flex flex-wrap gap-4 text-xs font-semibold text-zinc-650">
          <div class="flex items-center gap-1.5">
            <span class="w-3.5 h-3.5 rounded border border-zinc-300 bg-zinc-200 block shrink-0" />
            <span>Available Slot</span>
          </div>
          <div class="flex items-center gap-1.5">
            <span class="w-3.5 h-3.5 rounded border border-amber-300 bg-[#fef3c7] block shrink-0" />
            <span>Pending Booking</span>
          </div>
          <div class="flex items-center gap-1.5">
            <span class="w-3.5 h-3.5 rounded border border-blue-300 bg-[#dbeafe] block shrink-0" />
            <span>Confirmed</span>
          </div>
          <div class="flex items-center gap-1.5">
            <span class="w-3.5 h-3.5 rounded border border-emerald-300 bg-[#d1fae5] block shrink-0" />
            <span>Checked In</span>
          </div>
          <div class="flex items-center gap-1.5">
            <span class="w-3.5 h-3.5 rounded border border-green-300 bg-[#bbf7d0] block shrink-0" />
            <span>Completed</span>
          </div>
          <div class="flex items-center gap-1.5">
            <span class="w-3.5 h-3.5 rounded border border-rose-300 bg-[#ffe4e6] block shrink-0" />
            <span>No Show</span>
          </div>
        </div>
      </div>

      <!-- Create Slot or Book Member Dialog -->
      <Dialog :isOpen="isCreateOpen" :title="isPreFilledFlow ? 'Book Member Session' : 'Register Schedule Slot'" @close="isCreateOpen = false" size="md">
        <!-- Pre-filled member booking form -->
        <div v-if="isPreFilledFlow" class="space-y-4 font-sans">
          <div class="p-3.5 bg-zinc-50 border border-zinc-200 rounded-xl text-xs space-y-2 select-none">
            <div class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1">Target Slot Info</div>
            <div class="flex justify-between font-semibold">
              <span class="text-zinc-500">Coach</span>
              <span class="text-zinc-800">{{ coaches.find(c => c.id === selectedCoachId)?.user?.name }}</span>
            </div>
            <div class="flex justify-between font-semibold">
              <span class="text-zinc-500">Date</span>
              <span class="text-zinc-800">{{ preFilledSlot?.schedule_date }}</span>
            </div>
            <div class="flex justify-between font-semibold">
              <span class="text-zinc-500">Time Slot</span>
              <span class="text-zinc-800">{{ preFilledSlot?.start_time.substring(0, 5) }} - {{ preFilledSlot?.end_time.substring(0, 5) }}</span>
            </div>
          </div>

          <SectionTitle title="Client & details" description="Select the training client and add scheduling logs." />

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

          <!-- Notes Textarea -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Notes (Optional)</label>
            <textarea
              v-model="formNotes"
              rows="3"
              placeholder="Provide special instructions or booking details..."
              class="flex w-full rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 focus:ring-1"
            ></textarea>
          </div>
        </div>

        <!-- Normal schedule slot registration form -->
        <form v-else @submit.prevent="handleCreateSlotSubmit" class="space-y-4 font-sans">
          <SectionTitle title="Slot Parameters" description="Define calendar date, start time, and end time limits." />
          
          <div v-if="formError" class="text-xs text-rose-500 font-semibold bg-rose-50 p-2.5 rounded border border-rose-200">
            {{ formError }}
          </div>

          <Input
            label="Schedule Date"
            type="date"
            v-model="scheduleDate"
            required
          />

          <div class="grid grid-cols-2 gap-4">
            <Input
              label="Start Time"
              type="time"
              v-model="startTime"
              required
            />
            <Input
              label="End Time"
              type="time"
              v-model="endTime"
              required
            />
          </div>
        </form>

        <template #footer>
          <div class="flex justify-between w-full">
            <!-- Left Delete option (Only if slot click) -->
            <div>
              <button
                v-if="isPreFilledFlow && preFilledSlot"
                @click="promptConfirmAction('delete-slot')"
                class="px-3 py-1.5 text-xs font-bold rounded-lg border border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100 transition-colors shadow-xs cursor-pointer"
              >
                Delete Slot
              </button>
            </div>
            
            <!-- Right submit buttons -->
            <div class="flex gap-2">
              <Button variant="outline" @click="isCreateOpen = false">Cancel</Button>
              <Button
                v-if="isPreFilledFlow"
                @click="handleSaveBooking"
                :loading="isCreating"
              >
                Book Session
              </Button>
              <Button
                v-else
                @click="handleCreateSlotSubmit"
                :loading="isRegistering"
              >
                Register Slot
              </Button>
            </div>
          </div>
        </template>
      </Dialog>

      <!-- Polished Slide-over Drawer for Booking Details (identical to BookingManagementView) -->
      <div v-if="isDrawerOpen" class="fixed inset-0 z-50 overflow-hidden" aria-labelledby="slide-over-title" role="dialog" aria-modal="true">
        <div class="absolute inset-0 overflow-hidden">
          <div
            class="absolute inset-0 bg-zinc-900/40 backdrop-blur-xs transition-opacity duration-300"
            @click="closeDrawer"
          />

          <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10">
            <div class="pointer-events-auto w-screen max-w-md transform bg-white shadow-xl transition-all duration-300 ease-in-out border-l border-zinc-200 flex flex-col h-full select-none">
              <!-- Drawer Header -->
              <div class="bg-zinc-50 border-b border-zinc-200 px-6 py-5 flex items-center justify-between">
                <div>
                  <h2 class="text-base font-bold text-zinc-900 font-display" id="slide-over-title">Booking Details</h2>
                  <p class="text-[10px] text-zinc-400 font-mono mt-0.5 tracking-tight">ID: {{ selectedBooking?.id }}</p>
                </div>
                <button @click="closeDrawer" class="rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors focus:outline-hidden cursor-pointer p-1">
                  <X class="h-5 w-5" />
                </button>
              </div>

              <!-- Drawer Body -->
              <div class="relative flex-1 overflow-y-auto px-6 py-6 space-y-6">
                <div v-if="isDetailsLoading" class="space-y-4 animate-pulse">
                  <div class="h-16 bg-zinc-100 rounded-md"></div>
                  <div class="h-28 bg-zinc-100 rounded-md"></div>
                  <div class="h-24 bg-zinc-100 rounded-md"></div>
                  <div class="h-32 bg-zinc-100 rounded-md"></div>
                </div>

                <div v-else-if="selectedBooking" class="space-y-6">
                  <!-- General Status Badge -->
                  <div class="flex items-center justify-between p-3.5 bg-zinc-50 border border-zinc-200 rounded-xl shadow-xs">
                    <span class="text-xs font-bold text-zinc-505 uppercase tracking-wider">Status State</span>
                    <StatusBadge :status="selectedBooking.status || 'pending'" />
                  </div>

                  <!-- Member Block -->
                  <div class="space-y-2">
                    <h3 class="text-xs font-bold text-zinc-400 uppercase tracking-wider flex items-center gap-1.5 font-display">
                      <User class="h-3.5 w-3.5" /> Member snapshot
                    </h3>
                    <div class="p-4 border border-zinc-200 rounded-xl bg-zinc-50/50 space-y-3">
                      <div>
                        <div class="font-bold text-zinc-900 text-sm">
                          {{ selectedBooking.member_snapshot?.full_name || selectedBooking.member?.full_name }}
                        </div>
                        <div class="text-[10px] text-zinc-500 font-mono mt-0.5">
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

                  <!-- Coach Block -->
                  <div class="space-y-2">
                    <h3 class="text-xs font-bold text-zinc-400 uppercase tracking-wider flex items-center gap-1.5 font-display">
                      <Sparkles class="h-3.5 w-3.5" /> Assigned coach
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
                          <p class="font-semibold text-zinc-800 mt-0.5">
                            {{ branches.find(b => b.id === (selectedBooking.member?.branch_id || selectedBooking.coach?.branch_id))?.name || 'Central' }}
                          </p>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Membership snapshot block -->
                  <div class="space-y-2">
                    <h3 class="text-xs font-bold text-zinc-400 uppercase tracking-wider flex items-center gap-1.5 font-display">
                      <CheckSquare class="h-3.5 w-3.5" /> Membership snapshot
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

                  <!-- Schedule Slot -->
                  <div class="space-y-2">
                    <h3 class="text-xs font-bold text-zinc-400 uppercase tracking-wider flex items-center gap-1.5 font-display">
                      <Clock class="h-3.5 w-3.5" /> Schedule slot
                    </h3>
                    <div class="p-3.5 border border-zinc-200 rounded-xl bg-zinc-50/50 flex justify-between items-center text-sm font-bold text-zinc-800">
                      <div class="flex items-center space-x-2">
                        <Calendar class="h-4 w-4 text-zinc-400 shrink-0" />
                        <span>{{ selectedBooking.booking_date }}</span>
                      </div>
                      <div class="flex items-center space-x-2 text-zinc-650">
                        <Clock class="h-4 w-4 text-zinc-400 shrink-0" />
                        <span>{{ selectedBooking.schedule?.start_time?.substring(0, 5) }} - {{ selectedBooking.schedule?.end_time?.substring(0, 5) }}</span>
                      </div>
                    </div>
                  </div>

                  <!-- Booking notes -->
                  <div class="space-y-2">
                    <h3 class="text-xs font-bold text-zinc-400 uppercase tracking-wider flex items-center gap-1.5 font-display">
                      <Info class="h-3.5 w-3.5" /> Booking notes
                    </h3>
                    <div class="space-y-2">
                      <textarea
                        v-model="drawerNotesVal"
                        rows="2"
                        placeholder="Add session log or scheduling notes..."
                        class="flex w-full rounded-xl border border-zinc-200 bg-white px-3 py-1.5 text-xs shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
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
                    <h3 class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Audit timeline</h3>
                    <div class="p-4 border border-zinc-200 rounded-xl bg-zinc-50/50 text-xs space-y-2.5 font-semibold text-zinc-650">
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

                <div class="flex items-center gap-1.5">
                  <Button
                    v-if="selectedBooking.status === 'pending'"
                    @click="triggerStatusTransitionDirect('confirm')"
                    class="h-8.5 px-3.5 text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white"
                  >
                    Confirm Booking
                  </Button>
                  
                  <Button
                    v-if="selectedBooking.status === 'confirmed'"
                    @click="triggerStatusTransitionDirect('checkin')"
                    class="h-8.5 px-3.5 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white"
                  >
                    Check In Client
                  </Button>

                  <Button
                    v-if="selectedBooking.status === 'checked_in'"
                    @click="triggerStatusTransitionDirect('complete')"
                    class="h-8.5 px-3.5 text-xs font-bold bg-green-800 hover:bg-green-950 text-white animate-pulse"
                  >
                    Complete Session
                  </Button>

                  <Button
                    v-if="['pending', 'confirmed'].includes(selectedBooking.status)"
                    @click="promptConfirmAction('cancel')"
                    variant="outline"
                    class="h-8.5 px-3.5 text-xs font-bold text-zinc-700 hover:bg-zinc-100"
                  >
                    Cancel
                  </Button>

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
        :variant="confirmActionType === 'delete' || confirmActionType === 'cancel' || confirmActionType === 'delete-slot' ? 'destructive' : 'primary'"
        :loading="isPerformingAction"
        @confirm="executeAction"
        @close="isConfirmActionOpen = false"
      />

      <!-- Floating Hover Tooltip Card -->
      <Teleport to="body">
        <div
          v-if="hoverState.visible"
          class="absolute z-60 bg-zinc-900/95 text-white text-xs rounded-xl shadow-premium border border-zinc-800 p-3 select-none font-sans flex flex-col gap-1 pointer-events-none transition-opacity duration-200"
          :style="{
            left: `${hoverState.x}px`,
            top: `${hoverState.y}px`
          }"
        >
          <div class="font-bold border-b border-zinc-800 pb-1 text-zinc-50 flex items-center gap-1.5">
            <span
              class="w-2 h-2 rounded-full shrink-0"
              :class="{
                'bg-amber-400': hoverState.title.includes('pending'),
                'bg-blue-400': hoverState.title.includes('confirmed'),
                'bg-emerald-400': hoverState.title.includes('checked'),
                'bg-green-400': hoverState.title.includes('completed'),
                'bg-rose-400': hoverState.title.includes('show'),
                'bg-zinc-400': hoverState.type === 'slot',
              }"
            />
            {{ hoverState.title }}
          </div>
          <div class="whitespace-pre-line text-zinc-400 mt-1 select-none leading-relaxed font-semibold">
            {{ hoverState.details }}
          </div>
        </div>
      </Teleport>
    </div>
  </AdminLayout>
</template>

<style>
/* SaaS variable overrides for FullCalendar */
.fc {
  --fc-border-color: #e4e4e7;
  --fc-button-bg-color: #ffffff;
  --fc-button-border-color: #e4e4e7;
  --fc-button-hover-bg-color: #f4f4f5;
  --fc-button-hover-border-color: #d4d4d8;
  --fc-button-active-bg-color: #e4e4e7;
  --fc-button-active-border-color: #d4d4d8;
  --fc-page-bg-color: #ffffff;
}

.fc .fc-button-primary {
  color: #18181b;
  font-size: 12px;
  font-weight: 600;
  text-transform: capitalize;
  padding: 5px 10px;
  box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05);
}

.fc .fc-button-primary:not(:disabled).fc-button-active, 
.fc .fc-button-primary:not(:disabled):active {
  background-color: #f4f4f5;
  color: #18181b;
  border-color: #e4e4e7;
}

.fc .fc-toolbar-title {
  font-size: 15px !important;
  font-weight: 700;
  color: #18181b;
  font-family: 'Outfit', sans-serif;
}

.fc-theme-standard td, .fc-theme-standard th {
  border: 1px solid #e4e4e7 !important;
}

.fc .fc-timegrid-slot {
  height: 2.2em !important;
}
</style>
