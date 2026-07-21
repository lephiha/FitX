<script setup lang="ts">
import { FilterX } from 'lucide-vue-next'

interface Props {
  hasActiveFilters?: boolean
}

defineProps<Props>()

const emit = defineEmits<{
  (e: 'clear'): void
}>()
</script>

<template>
  <div class="flex items-center justify-between gap-4 flex-wrap pb-4 border-b border-zinc-100 mb-4 select-none">
    <div class="flex items-center space-x-2 flex-1 min-w-[280px] flex-wrap gap-y-2">
      <!-- Search, inputs, and dropdowns go here -->
      <slot />

      <!-- Reset button -->
      <button
        v-if="hasActiveFilters"
        @click="emit('clear')"
        class="inline-flex items-center gap-1 text-xs font-bold text-zinc-400 hover:text-zinc-900 border border-zinc-200 hover:border-zinc-300 rounded-md px-2.5 py-1.5 bg-white shadow-xs transition-all duration-200 cursor-pointer"
      >
        <FilterX class="h-3.5 w-3.5" />
        Clear Filters
      </button>
    </div>

    <!-- Extra slot on the right, e.g. for secondary tools or export buttons -->
    <div v-if="$slots.right" class="flex items-center gap-2">
      <slot name="right" />
    </div>
  </div>
</template>
