<script setup lang="ts">
import { Inbox } from 'lucide-vue-next'

interface Props {
  title: string
  description?: string
  icon?: any
}

defineProps<Props>()
</script>

<template>
  <div class="flex flex-col items-center justify-center text-center p-8 py-16 bg-white border border-zinc-200 rounded-xl shadow-premium select-none">
    <!-- Icon Circle -->
    <div class="p-4 bg-zinc-50 border border-zinc-200 rounded-full mb-4 text-zinc-400">
      <component :is="icon || Inbox" class="h-8 w-8 shrink-0" />
    </div>
    
    <!-- Title & Description -->
    <div class="max-w-sm space-y-1">
      <h3 class="text-base font-semibold text-zinc-900 font-display">
        {{ title }}
      </h3>
      <p v-if="description" class="text-xs text-zinc-400 font-sans">
        {{ description }}
      </p>
    </div>

    <!-- Actions slot -->
    <div v-if="$slots.actions" class="mt-5">
      <slot name="actions" />
    </div>
  </div>
</template>
