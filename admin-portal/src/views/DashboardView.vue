<script setup lang="ts">
import { useDashboard } from '@/composables/useDashboard'
import AdminLayout from '@/layouts/AdminLayout.vue'
import Card from '@/components/ui/Card.vue'
import { Building2, Users, UserCheck, CalendarDays } from 'lucide-vue-next'

const {
  branchesCount,
  usersCount,
  coachesCount,
  todaySchedulesCount,
  isLoading,
} = useDashboard()
</script>

<template>
  <AdminLayout>
    <div class="space-y-6">
      <!-- Welcome block -->
      <div>
        <h2 class="text-xl font-semibold tracking-tight text-zinc-900">System Overview</h2>
        <p class="text-sm text-zinc-500">Real-time status indicators for gym branch operations.</p>
      </div>

      <!-- Loading skeleton -->
      <div v-if="isLoading" class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        <div v-for="i in 4" :key="i" class="h-28 rounded-lg border border-zinc-200 bg-white animate-pulse" />
      </div>

      <!-- Stats Grid -->
      <div v-else class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        <!-- Branches -->
        <Card title="Total Branches">
          <div class="flex items-center justify-between">
            <div class="text-2xl font-bold text-zinc-900">{{ branchesCount }}</div>
            <div class="p-2 bg-zinc-50 rounded-md border border-zinc-200">
              <Building2 class="h-4 w-4 text-zinc-600" />
            </div>
          </div>
        </Card>

        <!-- Users -->
        <Card title="Total Users">
          <div class="flex items-center justify-between">
            <div class="text-2xl font-bold text-zinc-900">{{ usersCount }}</div>
            <div class="p-2 bg-zinc-50 rounded-md border border-zinc-200">
              <Users class="h-4 w-4 text-zinc-600" />
            </div>
          </div>
        </Card>

        <!-- Coaches -->
        <Card title="Active Coaches">
          <div class="flex items-center justify-between">
            <div class="text-2xl font-bold text-zinc-900">{{ coachesCount }}</div>
            <div class="p-2 bg-zinc-50 rounded-md border border-zinc-200">
              <UserCheck class="h-4 w-4 text-zinc-600" />
            </div>
          </div>
        </Card>

        <!-- Today's Schedules -->
        <Card title="Today's Slots">
          <div class="flex items-center justify-between">
            <div class="text-2xl font-bold text-zinc-900">{{ todaySchedulesCount }}</div>
            <div class="p-2 bg-zinc-50 rounded-md border border-zinc-200">
              <CalendarDays class="h-4 w-4 text-zinc-600" />
            </div>
          </div>
        </Card>
      </div>
    </div>
  </AdminLayout>
</template>
