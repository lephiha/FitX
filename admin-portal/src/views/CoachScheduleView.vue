<script setup lang="ts">
import { ref, watch, computed } from 'vue'
import { useSchedules } from '@/composables/useSchedules'
import AdminLayout from '@/layouts/AdminLayout.vue'
import Button from '@/components/ui/Button.vue'
import Input from '@/components/ui/Input.vue'
import Dialog from '@/components/ui/Dialog.vue'
import FullCalendar from '@fullcalendar/vue3'
import dayGridPlugin from '@fullcalendar/daygrid'
import timeGridPlugin from '@fullcalendar/timegrid'
import interactionPlugin from '@fullcalendar/interaction'

const {
  coaches,
  selectedCoachId,
  isLoadingCoaches,
  registerSlots,
  isRegistering,
  fetchCoachSlots,
} = useSchedules()

// Calendar events state
const calendarEvents = ref<any[]>([])
const visibleDates = ref<string[]>([])
const isFetchingEvents = ref(false)

// Dialog states
const isCreateOpen = ref(false)
const scheduleDate = ref('')
const startTime = ref('08:00')
const endTime = ref('09:00')
const formError = ref('')

// Set default coach once loaded
watch(coaches, (newCoaches) => {
  if (newCoaches.length > 0 && !selectedCoachId.value) {
    selectedCoachId.value = newCoaches[0].id || ''
  }
})

// Trigger reload of slots when coach selection changes
watch(selectedCoachId, () => {
  reloadEvents()
})

const reloadEvents = async () => {
  if (!selectedCoachId.value || visibleDates.value.length === 0) return
  isFetchingEvents.value = true
  try {
    const slots = await fetchCoachSlots(selectedCoachId.value, visibleDates.value)
    calendarEvents.value = slots.map((slot) => {
      // Parse dates and times
      const startIso = `${slot.schedule_date}T${slot.start_time}`
      const endIso = `${slot.schedule_date}T${slot.end_time}`
      return {
        id: slot.id,
        title: 'Available Slot',
        start: startIso,
        end: endIso,
        backgroundColor: '#e4e4e7', // zinc-200
        borderColor: '#d4d4d8', // zinc-300
        textColor: '#18181b', // zinc-900
      }
    })
  } catch (e) {
    console.error(e)
  } finally {
    isFetchingEvents.value = false
  }
}

// Generate array of Y-m-d date strings between start and end dates
const getDatesInRange = (startDate: Date, endDate: Date): string[] => {
  const dates: string[] = []
  const curr = new Date(startDate.getTime())
  // Avoid time zone shifts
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
  // Get all dates in current view
  visibleDates.value = getDatesInRange(info.start, info.end)
  reloadEvents()
}

const handleDateClick = (arg: any) => {
  // Pre-fill fields on cell click
  const clickedDate = arg.dateStr.split('T')[0]
  const clickedTime = arg.dateStr.includes('T') ? arg.dateStr.split('T')[1].substring(0, 5) : '08:00'
  
  // Set end time 1 hour later
  let endHour = Number(clickedTime.split(':')[0]) + 1
  const endMin = clickedTime.split(':')[1]
  const formattedEndTime = `${String(endHour).padStart(2, '0')}:${endMin}`

  scheduleDate.value = clickedDate
  startTime.value = clickedTime
  endTime.value = formattedEndTime
  formError.value = ''
  isCreateOpen.value = true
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
  } catch (err: any) {
    formError.value = err.response?.data?.message || 'Failed to register schedule slot.'
  }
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
}))
</script>

<template>
  <AdminLayout>
    <div class="space-y-4">
      <!-- Top selectors -->
      <div class="flex items-center space-x-4 bg-white p-4 border border-zinc-200 rounded-md shadow-xs">
        <div class="space-y-1">
          <label class="text-xs font-semibold text-zinc-500 uppercase tracking-wider block">
            Select Coach Timeline
          </label>
          <select
            v-model="selectedCoachId"
            class="h-9 w-64 rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
            :disabled="isLoadingCoaches"
          >
            <option v-if="isLoadingCoaches" value="">Loading coaches...</option>
            <option v-else-if="coaches.length === 0" value="">No active coaches found</option>
            <option v-for="coach in coaches" :key="coach.id" :value="coach.id">
              {{ coach.user?.name }} ({{ coach.employee_code }})
            </option>
          </select>
        </div>
        
        <div v-if="isFetchingEvents" class="pt-5 text-xs text-zinc-400 animate-pulse">
          Refreshing timeline slots...
        </div>
      </div>

      <!-- Calendar Panel -->
      <div class="bg-white border border-zinc-200 rounded-md p-6 shadow-xs">
        <FullCalendar :options="calendarOptions" />
      </div>

      <!-- Create Slot Modal -->
      <Dialog :isOpen="isCreateOpen" title="Register Schedule Slot" @close="isCreateOpen = false" size="sm">
        <form @submit.prevent="handleCreateSlotSubmit" class="space-y-4">
          <div v-if="formError" class="text-xs text-red-500 font-medium bg-red-50 p-2.5 rounded border border-red-200">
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
          <Button variant="outline" @click="isCreateOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleCreateSlotSubmit" :loading="isRegistering">Register Slot</Button>
        </template>
      </Dialog>
    </div>
  </AdminLayout>
</template>

<style>
/* Clean SaaS variables overrides for FullCalendar styling */
.fc {
  --fc-border-color: #e4e4e7; /* zinc-200 */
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
  font-size: 13px;
  font-weight: 500;
  text-transform: capitalize;
  padding: 6px 12px;
  box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05);
}

.fc .fc-button-primary:not(:disabled).fc-button-active, 
.fc .fc-button-primary:not(:disabled):active {
  background-color: #f4f4f5;
  color: #18181b;
  border-color: #e4e4e7;
}

.fc .fc-toolbar-title {
  font-size: 16px !important;
  font-weight: 600;
  color: #18181b;
}

.fc-theme-standard td, .fc-theme-standard th {
  border: 1px solid #e4e4e7 !important;
}

.fc .fc-timegrid-slot {
  height: 2.5em !important;
}
</style>
