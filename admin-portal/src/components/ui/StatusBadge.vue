<script setup lang="ts">
import { computed } from 'vue'

interface Props {
  status: string
}

const props = defineProps<Props>()

const badgeConfig = computed(() => {
  const s = props.status?.toLowerCase().trim()
  const base = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border transition-colors select-none font-sans uppercase tracking-wider'

  switch (s) {
    // Active states
    case 'active':
    case 'confirmed':
    case 'checked_in':
      return {
        class: `${base} bg-emerald-50 text-emerald-700 border-emerald-250`,
        label: props.status.replace('_', ' ')
      }
    // Completed states
    case 'completed':
      return {
        class: `${base} bg-green-100 text-green-800 border-green-300`,
        label: props.status
      }
    // Warning / Pending states
    case 'pending':
    case 'frozen':
      return {
        class: `${base} bg-amber-50 text-amber-700 border-amber-250`,
        label: props.status
      }
    // Danger / Suspended / Cancelled / No show states
    case 'inactive':
    case 'suspended':
    case 'cancelled':
    case 'expired':
    case 'no_show':
      return {
        class: `${base} bg-rose-50 text-rose-700 border-rose-250`,
        label: props.status.replace('_', ' ')
      }
    default:
      return {
        class: `${base} bg-zinc-50 text-zinc-650 border-zinc-200`,
        label: props.status || 'N/A'
      }
  }
})
</script>

<template>
  <span :class="badgeConfig.class">
    {{ badgeConfig.label }}
  </span>
</template>
