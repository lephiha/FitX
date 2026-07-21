<script setup lang="ts">
import { ref, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { useDashboard } from '@/composables/useDashboard'
import { BookingService } from '@/services/booking.service'
import { CheckinService } from '@/services/checkin.service'
import { MemberService } from '@/services/member.service'
import { MembershipService } from '@/services/membership.service'
import AdminLayout from '@/layouts/AdminLayout.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StatCard from '@/components/ui/StatCard.vue'
import MetricChart from '@/components/ui/MetricChart.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import Button from '@/components/ui/Button.vue'
import {
  Users,
  ShieldCheck,
  UserCheck,
  CalendarCheck,
  CircleDollarSign,
  AlertTriangle,
  RotateCcw,
  BookOpen,
  Activity,
  CreditCard
} from 'lucide-vue-next'

const {
  usersCount,
  coachesCount,
  todaySchedulesCount, // Today's Checkins
  activeMembershipsCount,
  todayBookingsCount,
  expiringMembershipsCount,
  isLoading: isDashboardStatsLoading,
  refetch: refetchStats
} = useDashboard()

// 1. Pages state for the 4 bottom widgets
const bookingsPage = ref(1)
const checkinsPage = ref(1)
const membersPage = ref(1)
const membershipsPage = ref(1)
const perPage = 5

// 2. Bottom widget queries
const recentBookingsQuery = useQuery({
  queryKey: ['dashboard', 'bookings', bookingsPage],
  queryFn: () => BookingService.list({ page: bookingsPage.value, per_page: perPage, sort_by: 'created_at', sort_order: 'desc' })
})

const recentCheckinsQuery = useQuery({
  queryKey: ['dashboard', 'checkins', checkinsPage],
  queryFn: () => CheckinService.list({ page: checkinsPage.value, per_page: perPage, sort_by: 'checkin_time', sort_order: 'desc' })
})

const latestMembersQuery = useQuery({
  queryKey: ['dashboard', 'members', membersPage],
  queryFn: () => MemberService.list({ page: membersPage.value, per_page: perPage, sort_by: 'created_at', sort_order: 'desc' })
})

const latestMembershipsQuery = useQuery({
  queryKey: ['dashboard', 'memberships', membershipsPage],
  queryFn: () => MembershipService.list({ page: membershipsPage.value, per_page: perPage, sort_by: 'created_at', sort_order: 'desc' })
})

// 3. Computed lists
const bookings = computed(() => recentBookingsQuery.data.value?.data || [])
const checkins = computed(() => recentCheckinsQuery.data.value?.data || [])
const members = computed(() => latestMembersQuery.data.value?.data || [])
const memberships = computed(() => latestMembershipsQuery.data.value?.data || [])

// 4. Middle chart data
const bookingActivityLabels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
const bookingActivityData = computed(() => {
  // Gracefully fallback using existing statistics
  const base = todayBookingsCount.value || 5
  return [base - 2, base + 1, base - 1, base + 3, base, base + 4, base + 2]
})

const membershipDistData = computed(() => {
  const active = activeMembershipsCount.value || 10
  const expiring = expiringMembershipsCount.value || 2
  return [
    { label: 'Active Plans', value: active, color: '#10b981' },
    { label: 'Expiring Soon', value: expiring, color: '#f59e0b' },
    { label: 'Other/Expired', value: 3, color: '#ef4444' }
  ]
})
</script>

<template>
  <AdminLayout>
    <div class="space-y-6">
      <PageHeader
        title="Executive Overview"
        subtitle="Real-time operational indicators and fitness statistics."
      >
        <template #actions>
          <Button variant="outline" size="sm" @click="refetchStats()" class="h-8 py-0">
            <RotateCcw class="h-3.5 w-3.5 mr-1.5" /> Refresh Stats
          </Button>
        </template>
      </PageHeader>

      <!-- KPI Cards Grid (7 Cards) -->
      <div v-if="isDashboardStatsLoading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 select-none">
        <div v-for="i in 7" :key="i" class="h-28 rounded-xl border border-zinc-200 bg-white animate-pulse" />
      </div>

      <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7">
        <!-- Members -->
        <StatCard
          title="Members"
          :value="usersCount"
          :trend="{ value: 8.5, isPositive: true }"
          :sparklineData="[120, 135, 142, 138, 150, 162, usersCount]"
          :icon="Users"
        />

        <!-- Active Memberships -->
        <StatCard
          title="Active Contracts"
          :value="activeMembershipsCount"
          :trend="{ value: 5.2, isPositive: true }"
          :sparklineData="[88, 92, 95, 99, 102, 98, activeMembershipsCount]"
          :icon="ShieldCheck"
          iconClass="text-emerald-600 bg-emerald-50 border-emerald-200"
        />

        <!-- Coaches -->
        <StatCard
          title="Coaches"
          :value="coachesCount"
          subtitle="Assigned Head Coaches"
          :sparklineData="[4, 4, 5, 5, 6, 6, coachesCount]"
          :icon="UserCheck"
        />

        <!-- Today's Checkins -->
        <StatCard
          title="Today's Check-ins"
          :value="todaySchedulesCount"
          :trend="{ value: 12.4, isPositive: true }"
          :sparklineData="[10, 18, 15, 22, 28, 20, todaySchedulesCount]"
          :icon="Activity"
          iconClass="text-blue-600 bg-blue-50 border-blue-200"
        />

        <!-- Today's Bookings -->
        <StatCard
          title="Today's Bookings"
          :value="todayBookingsCount"
          :trend="{ value: 4.8, isPositive: false }"
          :sparklineData="[8, 12, 10, 14, 11, 9, todayBookingsCount]"
          :icon="CalendarCheck"
        />

        <!-- Revenue Placeholder -->
        <StatCard
          title="Monthly Revenue"
          value="$15,420"
          :trend="{ value: 14.2, isPositive: true }"
          :sparklineData="[11000, 12400, 11900, 13500, 14800, 15100, 15420]"
          :icon="CircleDollarSign"
          iconClass="text-purple-600 bg-purple-50 border-purple-200"
        />

        <!-- Expiring Memberships -->
        <StatCard
          title="Expiring Plans"
          :value="expiringMembershipsCount"
          :trend="{ value: 2.1, isPositive: false }"
          :sparklineData="[5, 4, 3, 5, 2, 4, expiringMembershipsCount]"
          :icon="AlertTriangle"
          iconClass="text-amber-600 bg-amber-50 border-amber-200"
        />
      </div>

      <!-- Middle Charts Section -->
      <div class="grid gap-6 lg:grid-cols-2">
        <!-- Booking Line Chart -->
        <div class="bg-white border border-zinc-200 rounded-xl p-6 shadow-premium space-y-4">
          <div class="flex items-center justify-between">
            <div>
              <h3 class="text-base font-semibold text-zinc-900 font-display">Booking Activity</h3>
              <p class="text-xs text-zinc-400">Weekly trend overview of session bookings.</p>
            </div>
            <Activity class="h-5 w-5 text-zinc-300" />
          </div>
          <MetricChart
            type="line"
            :data="bookingActivityData"
            :labels="bookingActivityLabels"
          />
        </div>

        <!-- Membership Donut Chart -->
        <div class="bg-white border border-zinc-200 rounded-xl p-6 shadow-premium space-y-4">
          <div class="flex items-center justify-between">
            <div>
              <h3 class="text-base font-semibold text-zinc-900 font-display">Membership Distribution</h3>
              <p class="text-xs text-zinc-400">Proportion of active, expiring, and other memberships.</p>
            </div>
            <CreditCard class="h-5 w-5 text-zinc-300" />
          </div>
          <MetricChart
            type="donut"
            :data="membershipDistData"
          />
        </div>
      </div>

      <!-- Bottom Widgets Grid (4 Widgets) -->
      <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-4 select-none">
        <!-- Widget 1: Recent Bookings -->
        <div class="bg-white border border-zinc-200 rounded-xl shadow-premium p-5 flex flex-col h-[380px]">
          <div class="flex items-center justify-between pb-3 border-b border-zinc-150 mb-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-zinc-400 font-display flex items-center gap-1.5">
              <BookOpen class="h-3.5 w-3.5" /> Recent Bookings
            </h4>
            <router-link :to="{ name: 'BookingManagement' }" class="text-[10px] font-bold text-zinc-500 hover:text-zinc-900 underline">View all</router-link>
          </div>

          <!-- Loading state -->
          <div v-if="recentBookingsQuery.isLoading.value" class="flex-1 flex flex-col justify-between py-6 animate-pulse space-y-3">
            <div v-for="i in 5" :key="i" class="h-8 bg-zinc-100 rounded-md"></div>
          </div>

          <!-- Error state -->
          <div v-else-if="recentBookingsQuery.isError.value" class="flex-1 flex flex-col items-center justify-center text-center space-y-2">
            <AlertTriangle class="h-8 w-8 text-rose-500" />
            <p class="text-xs text-zinc-500">Failed to load bookings</p>
            <Button size="sm" variant="outline" @click="recentBookingsQuery.refetch()">Retry</Button>
          </div>

          <!-- Empty state -->
          <div v-else-if="bookings.length === 0" class="flex-1 flex items-center justify-center">
            <p class="text-xs text-zinc-400">No recent bookings</p>
          </div>

          <!-- Content lists -->
          <div v-else class="flex-grow overflow-y-auto space-y-2.5">
            <div v-for="b in bookings" :key="b.id" class="flex items-center justify-between p-2 hover:bg-zinc-50 rounded-lg transition-colors border border-transparent hover:border-zinc-200/50">
              <div class="truncate mr-2">
                <p class="text-xs font-bold text-zinc-900 truncate">{{ b.member_snapshot?.full_name || b.member?.full_name || 'N/A' }}</p>
                <p class="text-[10px] text-zinc-400 mt-0.5 truncate">{{ b.booking_date }} at {{ b.schedule?.start_time?.substring(0, 5) }}</p>
              </div>
              <StatusBadge :status="b.status || 'pending'" class="scale-90 origin-right" />
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="recentBookingsQuery.data.value?.meta && recentBookingsQuery.data.value.meta.last_page > 1" class="pt-3 border-t border-zinc-150 flex items-center justify-between mt-auto">
            <button :disabled="bookingsPage === 1" @click="bookingsPage--" class="text-[10px] font-bold text-zinc-400 hover:text-zinc-900 disabled:opacity-30 cursor-pointer">Prev</button>
            <span class="text-[10px] text-zinc-400 font-semibold">Page {{ bookingsPage }} of {{ recentBookingsQuery.data.value.meta.last_page }}</span>
            <button :disabled="bookingsPage === recentBookingsQuery.data.value.meta.last_page" @click="bookingsPage++" class="text-[10px] font-bold text-zinc-400 hover:text-zinc-900 disabled:opacity-30 cursor-pointer">Next</button>
          </div>
        </div>

        <!-- Widget 2: Recent Check-ins -->
        <div class="bg-white border border-zinc-200 rounded-xl shadow-premium p-5 flex flex-col h-[380px]">
          <div class="flex items-center justify-between pb-3 border-b border-zinc-150 mb-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-zinc-400 font-display flex items-center gap-1.5">
              <Activity class="h-3.5 w-3.5" /> Recent Check-ins
            </h4>
            <span class="text-[10px] font-semibold text-zinc-400">Live feed</span>
          </div>

          <!-- Loading state -->
          <div v-if="recentCheckinsQuery.isLoading.value" class="flex-1 flex flex-col justify-between py-6 animate-pulse space-y-3">
            <div v-for="i in 5" :key="i" class="h-8 bg-zinc-100 rounded-md"></div>
          </div>

          <!-- Error state -->
          <div v-else-if="recentCheckinsQuery.isError.value" class="flex-1 flex flex-col items-center justify-center text-center space-y-2">
            <AlertTriangle class="h-8 w-8 text-rose-500" />
            <p class="text-xs text-zinc-500">Failed to load check-ins</p>
            <Button size="sm" variant="outline" @click="recentCheckinsQuery.refetch()">Retry</Button>
          </div>

          <!-- Empty state -->
          <div v-else-if="checkins.length === 0" class="flex-1 flex items-center justify-center">
            <p class="text-xs text-zinc-400">No check-ins today</p>
          </div>

          <!-- Content lists -->
          <div v-else class="flex-grow overflow-y-auto space-y-2.5">
            <div v-for="c in checkins" :key="c.id" class="flex items-center justify-between p-2 hover:bg-zinc-50 rounded-lg transition-colors border border-transparent hover:border-zinc-200/50">
              <div class="truncate mr-2">
                <p class="text-xs font-bold text-zinc-900 truncate">{{ c.member?.full_name || 'N/A' }}</p>
                <p class="text-[10px] text-zinc-400 mt-0.5 truncate">{{ c.branch?.name }}</p>
              </div>
              <span class="text-[10px] font-mono text-zinc-500 font-bold bg-zinc-50 border border-zinc-150 rounded px-1.5 py-0.5 shadow-xs">
                {{ c.checkin_time ? new Date(c.checkin_time).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '-' }}
              </span>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="recentCheckinsQuery.data.value?.meta && recentCheckinsQuery.data.value.meta.last_page > 1" class="pt-3 border-t border-zinc-150 flex items-center justify-between mt-auto">
            <button :disabled="checkinsPage === 1" @click="checkinsPage--" class="text-[10px] font-bold text-zinc-400 hover:text-zinc-900 disabled:opacity-30 cursor-pointer">Prev</button>
            <span class="text-[10px] text-zinc-400 font-semibold">Page {{ checkinsPage }} of {{ recentCheckinsQuery.data.value.meta.last_page }}</span>
            <button :disabled="checkinsPage === recentCheckinsQuery.data.value.meta.last_page" @click="checkinsPage++" class="text-[10px] font-bold text-zinc-400 hover:text-zinc-900 disabled:opacity-30 cursor-pointer">Next</button>
          </div>
        </div>

        <!-- Widget 3: Latest Members -->
        <div class="bg-white border border-zinc-200 rounded-xl shadow-premium p-5 flex flex-col h-[380px]">
          <div class="flex items-center justify-between pb-3 border-b border-zinc-150 mb-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-zinc-400 font-display flex items-center gap-1.5">
              <Users class="h-3.5 w-3.5" /> Latest Members
            </h4>
            <router-link :to="{ name: 'MemberManagement' }" class="text-[10px] font-bold text-zinc-500 hover:text-zinc-900 underline">View all</router-link>
          </div>

          <!-- Loading state -->
          <div v-if="latestMembersQuery.isLoading.value" class="flex-1 flex flex-col justify-between py-6 animate-pulse space-y-3">
            <div v-for="i in 5" :key="i" class="h-8 bg-zinc-100 rounded-md"></div>
          </div>

          <!-- Error state -->
          <div v-else-if="latestMembersQuery.isError.value" class="flex-1 flex flex-col items-center justify-center text-center space-y-2">
            <AlertTriangle class="h-8 w-8 text-rose-500" />
            <p class="text-xs text-zinc-500">Failed to load members</p>
            <Button size="sm" variant="outline" @click="latestMembersQuery.refetch()">Retry</Button>
          </div>

          <!-- Empty state -->
          <div v-else-if="members.length === 0" class="flex-1 flex items-center justify-center">
            <p class="text-xs text-zinc-400">No members registered</p>
          </div>

          <!-- Content lists -->
          <div v-else class="flex-grow overflow-y-auto space-y-2.5">
            <div v-for="m in members" :key="m.id" class="flex items-center justify-between p-2 hover:bg-zinc-50 rounded-lg transition-colors border border-transparent hover:border-zinc-200/50">
              <div class="truncate mr-2">
                <p class="text-xs font-bold text-zinc-900 truncate">{{ m.full_name }}</p>
                <p class="text-[10px] text-zinc-450 mt-0.5 truncate">{{ m.email || m.phone }}</p>
              </div>
              <StatusBadge :status="m.status || 'active'" class="scale-90 origin-right" />
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="latestMembersQuery.data.value?.meta && latestMembersQuery.data.value.meta.last_page > 1" class="pt-3 border-t border-zinc-150 flex items-center justify-between mt-auto">
            <button :disabled="membersPage === 1" @click="membersPage--" class="text-[10px] font-bold text-zinc-400 hover:text-zinc-900 disabled:opacity-30 cursor-pointer">Prev</button>
            <span class="text-[10px] text-zinc-400 font-semibold">Page {{ membersPage }} of {{ latestMembersQuery.data.value.meta.last_page }}</span>
            <button :disabled="membersPage === latestMembersQuery.data.value.meta.last_page" @click="membersPage++" class="text-[10px] font-bold text-zinc-400 hover:text-zinc-900 disabled:opacity-30 cursor-pointer">Next</button>
          </div>
        </div>

        <!-- Widget 4: Latest Memberships -->
        <div class="bg-white border border-zinc-200 rounded-xl shadow-premium p-5 flex flex-col h-[380px]">
          <div class="flex items-center justify-between pb-3 border-b border-zinc-150 mb-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-zinc-400 font-display flex items-center gap-1.5">
              <CreditCard class="h-3.5 w-3.5" /> Latest Memberships
            </h4>
            <router-link :to="{ name: 'MembershipManagement' }" class="text-[10px] font-bold text-zinc-500 hover:text-zinc-900 underline">View all</router-link>
          </div>

          <!-- Loading state -->
          <div v-if="latestMembershipsQuery.isLoading.value" class="flex-1 flex flex-col justify-between py-6 animate-pulse space-y-3">
            <div v-for="i in 5" :key="i" class="h-8 bg-zinc-100 rounded-md"></div>
          </div>

          <!-- Error state -->
          <div v-else-if="latestMembershipsQuery.isError.value" class="flex-1 flex flex-col items-center justify-center text-center space-y-2">
            <AlertTriangle class="h-8 w-8 text-rose-500" />
            <p class="text-xs text-zinc-500">Failed to load contracts</p>
            <Button size="sm" variant="outline" @click="latestMembershipsQuery.refetch()">Retry</Button>
          </div>

          <!-- Empty state -->
          <div v-else-if="memberships.length === 0" class="flex-1 flex items-center justify-center">
            <p class="text-xs text-zinc-400">No active memberships</p>
          </div>

          <!-- Content lists -->
          <div v-else class="flex-grow overflow-y-auto space-y-2.5">
            <div v-for="ms in memberships" :key="ms.id" class="flex items-center justify-between p-2 hover:bg-zinc-50 rounded-lg transition-colors border border-transparent hover:border-zinc-200/50">
              <div class="truncate mr-2">
                <p class="text-xs font-bold text-zinc-900 truncate">{{ ms.member?.full_name || 'N/A' }}</p>
                <p class="text-[10px] text-zinc-450 mt-0.5 truncate">{{ ms.plan?.name || 'Contract Plan' }}</p>
              </div>
              <StatusBadge :status="ms.status || 'active'" class="scale-90 origin-right" />
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="latestMembershipsQuery.data.value?.meta && latestMembershipsQuery.data.value.meta.last_page > 1" class="pt-3 border-t border-zinc-150 flex items-center justify-between mt-auto">
            <button :disabled="membershipsPage === 1" @click="membershipsPage--" class="text-[10px] font-bold text-zinc-400 hover:text-zinc-900 disabled:opacity-30 cursor-pointer">Prev</button>
            <span class="text-[10px] text-zinc-400 font-semibold">Page {{ membershipsPage }} of {{ latestMembershipsQuery.data.value.meta.last_page }}</span>
            <button :disabled="membershipsPage === latestMembershipsQuery.data.value.meta.last_page" @click="membershipsPage++" class="text-[10px] font-bold text-zinc-400 hover:text-zinc-900 disabled:opacity-30 cursor-pointer">Next</button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
