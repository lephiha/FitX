<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { usePermission } from '@/composables/usePermission'
import Avatar from '@/components/ui/Avatar.vue'
import {
  LayoutDashboard,
  Building2,
  Users,
  Calendar,
  LogOut,
  Menu,
  X,
  UserCheck,
  Dumbbell,
  Sparkles,
  BadgeDollarSign,
  CalendarCheck,
  ChevronLeft,
  ChevronRight,
  Bell,
  Search,
  ChevronDown
} from 'lucide-vue-next'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const { can } = usePermission()

const sidebarOpen = ref(false)
const sidebarCollapsed = ref(false)
const profileDropdownOpen = ref(false)
const notificationsOpen = ref(false)

const handleLogout = () => {
  authStore.logout()
  router.push({ name: 'Login' })
}

// Grouped navigation structure
const navGroups = [
  {
    title: 'Overview',
    items: [
      { name: 'Dashboard', routeName: 'Dashboard', icon: LayoutDashboard, permission: null },
    ]
  },
  {
    title: 'Gym Settings',
    items: [
      { name: 'Branches', routeName: 'BranchManagement', icon: Building2, permission: 'manage_branches' },
      { name: 'Users', routeName: 'UserManagement', icon: Users, permission: 'manage_users' },
      { name: 'Coaches', routeName: 'CoachManagement', icon: UserCheck, permission: 'manage_coaches' },
    ]
  },
  {
    title: 'Memberships',
    items: [
      { name: 'Members', routeName: 'MemberManagement', icon: Dumbbell, permission: 'manage_members' },
      { name: 'Plans', routeName: 'PackageManagement', icon: Sparkles, permission: 'manage_packages' },
      { name: 'Memberships', routeName: 'MembershipManagement', icon: BadgeDollarSign, permission: 'manage_memberships' },
    ]
  },
  {
    title: 'Scheduling',
    items: [
      { name: 'Bookings', routeName: 'BookingManagement', icon: CalendarCheck, permission: 'manage_bookings' },
      { name: 'Schedules', routeName: 'CoachSchedule', icon: Calendar, permission: 'manage_schedules' },
    ]
  }
]

// Computed breadcrumbs
const breadcrumbs = computed(() => {
  const list: any[] = [{ label: 'FitX Admin', to: { name: 'Dashboard' } }]
  if (route.name && route.name !== 'Dashboard') {
    const rawLabel = String(route.name)
      .replace('Management', '')
      .replace('CoachSchedule', 'Schedules')
    list.push({ label: rawLabel, to: undefined })
  }
  return list
})

// Active route helper
const isRouteActive = (name: string) => {
  return route.name === name
}

const handleQuickAction = () => {
  // Direct user to create a booking or perform quick task
  router.push({ name: 'BookingManagement' })
}
</script>

<template>
  <div class="min-h-screen bg-[#fafafa] flex font-sans text-zinc-950 antialiased">
    <!-- Mobile sidebar overlay -->
    <div
      v-if="sidebarOpen"
      class="fixed inset-0 z-40 bg-zinc-900/40 backdrop-blur-xs lg:hidden transition-opacity duration-300"
      @click="sidebarOpen = false"
    />

    <!-- Sidebar Container -->
    <aside
      class="fixed inset-y-0 left-0 z-40 bg-white border-r border-zinc-200/80 transition-all duration-300 ease-in-out flex flex-col shadow-premium"
      :class="[
        sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        sidebarCollapsed ? 'lg:w-20' : 'w-64'
      ]"
    >
      <!-- Brand Logo Header -->
      <div class="h-16 flex items-center justify-between px-5 border-b border-zinc-150">
        <div class="flex items-center space-x-2.5 overflow-hidden">
          <span class="p-1.5 bg-zinc-950 text-white rounded-lg font-bold text-sm tracking-wide shrink-0">FX</span>
          <span
            v-if="!sidebarCollapsed"
            class="text-base font-extrabold text-zinc-950 tracking-tight font-display transition-opacity duration-200 select-none whitespace-nowrap"
          >
            FitX Admin
          </span>
        </div>
        <button
          @click="sidebarOpen = false"
          class="lg:hidden p-1 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-50 transition-colors cursor-pointer"
        >
          <X class="h-5 w-5" />
        </button>
      </div>

      <!-- Navigation links (grouped) -->
      <nav class="flex-1 py-6 overflow-y-auto px-3 space-y-5 select-none custom-scrollbar">
        <div v-for="group in navGroups" :key="group.title" class="space-y-1">
          <!-- Group Title Header -->
          <h4
            v-if="!sidebarCollapsed"
            class="px-3.5 text-[10px] font-bold uppercase tracking-wider text-zinc-400 font-display select-none pb-1"
          >
            {{ group.title }}
          </h4>
          
          <!-- Group Items -->
          <div class="space-y-0.5">
            <template v-for="item in group.items" :key="item.name">
              <router-link
                v-if="!item.permission || can(item.permission as any)"
                :to="{ name: item.routeName }"
                class="group relative flex items-center px-3.5 py-2.5 text-xs font-semibold rounded-lg transition-all duration-200 cursor-pointer"
                :class="
                  isRouteActive(item.routeName)
                    ? 'bg-zinc-100/90 text-zinc-900'
                    : 'text-zinc-500 hover:text-zinc-900 hover:bg-zinc-50/70'
                "
              >
                <!-- Active Accent line indicators on left -->
                <span
                  v-if="isRouteActive(item.routeName)"
                  class="absolute left-0 top-1/4 bottom-1/4 w-1 bg-zinc-900 rounded-r-full"
                />

                <component
                  :is="item.icon"
                  class="h-4.5 w-4.5 shrink-0 transition-colors duration-250"
                  :class="[
                    sidebarCollapsed ? 'mx-auto' : 'mr-3',
                    isRouteActive(item.routeName) ? 'text-zinc-900' : 'text-zinc-400 group-hover:text-zinc-650'
                  ]"
                />
                
                <span v-if="!sidebarCollapsed" class="font-sans leading-none">{{ item.name }}</span>

                <!-- Hover tooltips on collapsed state -->
                <div
                  v-if="sidebarCollapsed"
                  class="absolute left-full ml-2 px-2.5 py-1.5 bg-zinc-900 text-zinc-50 text-[10px] font-bold rounded-md opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none z-50 whitespace-nowrap shadow-premium"
                >
                  {{ item.name }}
                </div>
              </router-link>
            </template>
          </div>
        </div>
      </nav>

      <!-- Sidebar footer (User profile) -->
      <div class="p-3 border-t border-zinc-150 bg-zinc-50/70 flex flex-col gap-2">
        <!-- Collapse Toggle for Desktop -->
        <button
          @click="sidebarCollapsed = !sidebarCollapsed"
          class="hidden lg:flex items-center justify-center p-2 rounded-lg text-zinc-400 hover:text-zinc-900 hover:bg-zinc-150 transition-colors w-full cursor-pointer border border-transparent hover:border-zinc-200/60"
        >
          <ChevronLeft v-if="!sidebarCollapsed" class="h-4 w-4" />
          <ChevronRight v-else class="h-4 w-4" />
        </button>

        <!-- User Information footer -->
        <div class="flex items-center justify-between p-1.5 rounded-xl border border-zinc-200/50 bg-white shadow-xs">
          <div class="flex items-center min-w-0">
            <Avatar :name="authStore.user?.name || 'User'" size="sm" class="shrink-0" />
            <div v-if="!sidebarCollapsed" class="ml-2.5 truncate font-sans">
              <p class="text-xs font-bold text-zinc-800 truncate">{{ authStore.user?.name }}</p>
              <p class="text-[10px] text-zinc-400 font-semibold uppercase tracking-wider truncate mt-0.5">{{ authStore.user?.role?.replace('_', ' ') }}</p>
            </div>
          </div>
          <button
            v-if="!sidebarCollapsed"
            @click="handleLogout"
            class="p-1.5 rounded-md text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
            title="Log Out"
          >
            <LogOut class="h-4 w-4" />
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Content Area Wrapper -->
    <div
      class="flex-1 flex flex-col min-w-0 transition-all duration-300"
      :class="[sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64']"
    >
      <!-- Topbar Header -->
      <header class="h-16 bg-white border-b border-zinc-200/80 flex items-center justify-between px-6 shrink-0 sticky top-0 z-35 shadow-xs select-none">
        <!-- Breadcrumbs & Sidebar trigger on Mobile -->
        <div class="flex items-center space-x-3">
          <button
            @click="sidebarOpen = true"
            class="lg:hidden p-2 rounded-lg text-zinc-500 hover:text-zinc-900 hover:bg-zinc-50 cursor-pointer"
          >
            <Menu class="h-5 w-5" />
          </button>
          
          <!-- Breadcrumb navigation -->
          <nav class="hidden md:flex items-center space-x-1.5 text-xs text-zinc-450 font-semibold font-sans">
            <template v-for="(crumb, idx) in breadcrumbs" :key="idx">
              <router-link
                v-if="crumb.to"
                :to="crumb.to"
                class="hover:text-zinc-900 transition-colors"
              >
                {{ crumb.label }}
              </router-link>
              <span v-else class="text-zinc-650 font-bold capitalize">{{ crumb.label }}</span>
              <span v-if="idx < breadcrumbs.length - 1" class="text-zinc-300 font-normal">/</span>
            </template>
          </nav>
        </div>

        <!-- Right Side elements -->
        <div class="flex items-center space-x-4">
          <!-- Global Search (UI Only) -->
          <div class="relative hidden sm:block w-48">
            <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 pointer-events-none text-zinc-400">
              <Search class="h-3.5 w-3.5" />
            </span>
            <input
              type="text"
              placeholder="Quick search..."
              class="pl-8 pr-3 py-1.5 h-8 w-full rounded-md border border-zinc-200 bg-zinc-50/50 text-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 transition-colors placeholder:text-zinc-400"
            />
          </div>

          <!-- Quick Action button -->
          <button
            @click="handleQuickAction"
            class="hidden sm:inline-flex items-center justify-center px-3 h-8 text-xs font-bold bg-zinc-900 hover:bg-zinc-800 text-zinc-50 rounded-md transition-all shadow-sm cursor-pointer select-none"
          >
            Quick Actions
          </button>

          <!-- Divider line -->
          <span class="h-4 w-px bg-zinc-200 hidden sm:inline" />

          <!-- Notification Bell -->
          <div class="relative">
            <button
              @click="notificationsOpen = !notificationsOpen"
              class="p-2 rounded-lg text-zinc-400 hover:text-zinc-800 hover:bg-zinc-50 relative transition-colors cursor-pointer"
            >
              <Bell class="h-4.5 w-4.5" />
              <!-- Pulsing indicator -->
              <span class="absolute top-1.5 right-1.5 flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-red-500"></span>
              </span>
            </button>

            <!-- Notification list mock -->
            <div
              v-if="notificationsOpen"
              class="absolute right-0 mt-2 w-64 bg-white border border-zinc-200 rounded-lg shadow-premium py-2 z-50 font-sans"
            >
              <div class="px-4 py-1.5 border-b border-zinc-100 text-xs font-bold text-zinc-400 uppercase tracking-wider">
                Notifications
              </div>
              <div class="px-4 py-3 text-xs text-zinc-500 text-center">
                All caught up! No unread notifications.
              </div>
            </div>
          </div>

          <!-- Profile Dropdown Menu -->
          <div class="relative">
            <button
              @click="profileDropdownOpen = !profileDropdownOpen"
              class="flex items-center space-x-1.5 p-1 rounded-lg hover:bg-zinc-50 transition-colors cursor-pointer border border-transparent hover:border-zinc-200/50"
            >
              <Avatar :name="authStore.user?.name || 'User'" size="sm" />
              <ChevronDown class="h-3.5 w-3.5 text-zinc-400 shrink-0" />
            </button>

            <div
              v-if="profileDropdownOpen"
              class="absolute right-0 mt-2 w-48 bg-white border border-zinc-200 rounded-lg shadow-premium py-2 z-50 font-sans"
            >
              <div class="px-4 py-2 border-b border-zinc-100">
                <p class="text-xs font-bold text-zinc-800 truncate">{{ authStore.user?.name }}</p>
                <p class="text-[10px] text-zinc-400 font-semibold truncate">{{ authStore.user?.email }}</p>
              </div>
              
              <button
                @click="handleLogout"
                class="w-full text-left px-4 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors flex items-center space-x-2 cursor-pointer"
              >
                <LogOut class="h-4 w-4 shrink-0" />
                <span>Sign Out</span>
              </button>
            </div>
          </div>
        </div>
      </header>

      <!-- Main Workspace Scroll Panel -->
      <main class="flex-1 p-6 overflow-y-auto">
        <slot />
      </main>
    </div>
  </div>
</template>

<style>
/* Clean scrollbar style */
.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #f1f1f1;
  border-radius: 99px;
}
.custom-scrollbar:hover::-webkit-scrollbar-thumb {
  background: #e4e4e7;
}
</style>
