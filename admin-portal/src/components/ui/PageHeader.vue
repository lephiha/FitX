<script setup lang="ts">
import { ChevronRight } from 'lucide-vue-next'

interface Breadcrumb {
  label: string
  to?: string | { name: string }
}

interface Props {
  title: string
  subtitle?: string
  breadcrumbs?: Breadcrumb[]
}

defineProps<Props>()
</script>

<template>
  <div class="flex flex-col gap-1 md:flex-row md:items-center md:justify-between pb-6 border-b border-zinc-200">
    <!-- Title & Breadcrumbs -->
    <div class="space-y-1.5">
      <!-- Breadcrumbs -->
      <nav v-if="breadcrumbs && breadcrumbs.length > 0" class="flex items-center space-x-1.5 text-xs text-zinc-500 font-sans">
        <template v-for="(crumb, idx) in breadcrumbs" :key="idx">
          <router-link
            v-if="crumb.to"
            :to="crumb.to"
            class="hover:text-zinc-900 transition-colors"
          >
            {{ crumb.label }}
          </router-link>
          <span v-else class="text-zinc-400 font-medium select-none">{{ crumb.label }}</span>
          <ChevronRight v-if="idx < breadcrumbs.length - 1" class="h-3 w-3 text-zinc-400 shrink-0" />
        </template>
      </nav>

      <!-- Title & Subtitle -->
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-zinc-900 font-display select-none">
          {{ title }}
        </h1>
        <p v-if="subtitle" class="text-sm text-zinc-500 font-sans mt-0.5 select-none">
          {{ subtitle }}
        </p>
      </div>
    </div>

    <!-- Actions slot -->
    <div v-if="$slots.actions" class="flex items-center gap-2 mt-4 md:mt-0">
      <slot name="actions" />
    </div>
  </div>
</template>
