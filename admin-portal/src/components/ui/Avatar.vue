<script setup lang="ts">
import { computed } from 'vue'

interface Props {
  name?: string
  src?: string | null
  size?: 'sm' | 'md' | 'lg'
}

const props = withDefaults(defineProps<Props>(), {
  name: '?',
  src: null,
  size: 'md',
})

const initials = computed(() => {
  const parts = props.name.trim().split(/\s+/)
  if (parts.length === 0) return '?'
  if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase()
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase()
})

const sizeClasses = {
  sm: 'h-8 w-8 text-xs font-semibold',
  md: 'h-10 w-10 text-sm font-semibold',
  lg: 'h-12 w-12 text-base font-semibold',
}
</script>

<template>
  <div
    class="relative inline-flex items-center justify-center shrink-0 rounded-full bg-zinc-100 text-zinc-800 border border-zinc-200/50 overflow-hidden select-none"
    :class="sizeClasses[size]"
  >
    <img
      v-if="src"
      :src="src"
      :alt="name"
      class="h-full w-full object-cover"
    />
    <span v-else class="font-sans leading-none">{{ initials }}</span>
  </div>
</template>
