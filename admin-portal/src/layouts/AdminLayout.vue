<script setup lang="ts">
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { usePermission } from '@/composables/usePermission'
import {
  LayoutDashboard,
  Building2,
  Users,
  Calendar,
  LogOut,
  Menu,
  X,
  UserCheck
} from 'lucide-vue-next'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const { can } = usePermission()

const sidebarOpen = ref(false)

const handleLogout = () => {
  authStore.logout()
  router.push({ name: 'Login' })
}

// Sidebar links configuration
const navigation = [
  { name: 'Dashboard', routeName: 'Dashboard', icon: LayoutDashboard, permission: null },
  { name: 'Branches', routeName: 'BranchManagement', icon: Building2, permission: 'manage_branches' },
  { name: 'Users', routeName: 'UserManagement', icon: Users, permission: 'manage_users' },
  { name: 'Coaches', routeName: 'CoachManagement', icon: UserCheck, permission: 'manage_coaches' },
  { name: 'Schedules', routeName: 'CoachSchedule', icon: Calendar, permission: 'manage_schedules' },
] as const
</script>

<template>
  <div class="min-h-screen bg-zinc-50 flex">
    <!-- Mobile sidebar overlay -->
    <div
      v-if="sidebarOpen"
      class="fixed inset-0 z-40 bg-zinc-600/75 lg:hidden transition-opacity"
      @click="sidebarOpen = false"
    />

    <!-- Sidebar Container -->
    <aside
      class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-zinc-200 transform lg:transform-none lg:opacity-100 transition-all duration-200 flex flex-col"
      :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    >
      <!-- Brand Logo -->
      <div class="h-16 flex items-center justify-between px-6 border-b border-zinc-200">
        <span class="text-lg font-bold text-zinc-900 tracking-tight">FitX Admin</span>
        <button
          @click="sidebarOpen = false"
          class="lg:hidden p-1 rounded-md text-zinc-500 hover:text-zinc-900 hover:bg-zinc-100"
        >
          <X class="h-5 w-5" />
        </button>
      </div>

      <!-- Nav Links -->
      <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
        <template v-for="item in navigation" :key="item.name">
          <router-link
            v-if="!item.permission || can(item.permission)"
            :to="{ name: item.routeName }"
            class="group flex items-center px-3 py-2 text-sm font-medium rounded-md transition-colors"
            :class="
              route.name === item.routeName
                ? 'bg-zinc-100 text-zinc-900'
                : 'text-zinc-600 hover:text-zinc-900 hover:bg-zinc-50'
            "
          >
            <component
              :is="item.icon"
              class="mr-3 h-4 w-4 shrink-0 transition-colors"
              :class="route.name === item.routeName ? 'text-zinc-900' : 'text-zinc-400 group-hover:text-zinc-500'"
            />
            {{ item.name }}
          </router-link>
        </template>
      </nav>

      <!-- User footer inside sidebar -->
      <div class="p-4 border-t border-zinc-200 bg-zinc-50">
        <div class="flex items-center justify-between">
          <div class="truncate mr-2">
            <p class="text-sm font-semibold text-zinc-900 truncate">{{ authStore.user?.name }}</p>
            <p class="text-xs text-zinc-500 capitalize truncate">{{ authStore.user?.role?.replace('_', ' ') }}</p>
          </div>
          <button
            @click="handleLogout"
            class="p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-200 transition-colors cursor-pointer"
            title="Log Out"
          >
            <LogOut class="h-4 w-4" />
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col lg:pl-64 min-w-0">
      <!-- Top Header -->
      <header class="h-16 bg-white border-b border-zinc-200 flex items-center justify-between px-6 shrink-0">
        <div class="flex items-center">
          <button
            @click="sidebarOpen = true"
            class="lg:hidden -ml-2 mr-2 p-2 rounded-md text-zinc-500 hover:text-zinc-900 hover:bg-zinc-100 focus:outline-hidden"
          >
            <Menu class="h-5 w-5" />
          </button>
          <h1 class="text-md font-semibold text-zinc-900 capitalize">
            {{ route.meta.requiredPermission ? route.name?.toString().replace('Management', ' Management').replace('CoachSchedule', 'Schedule Management') : route.name }}
          </h1>
        </div>
        
        <!-- Header Info badges -->
        <div class="flex items-center space-x-4">
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-zinc-100 text-zinc-800 border border-zinc-200">
            Role: {{ authStore.currentRole?.toUpperCase().replace('_', ' ') }}
          </span>
        </div>
      </header>

      <!-- Workspace Area -->
      <main class="flex-1 p-6 overflow-y-auto">
        <slot />
      </main>
    </div>
  </div>
</template>
