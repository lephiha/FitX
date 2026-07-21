<script setup lang="ts">
import { computed } from 'vue'

interface Props {
  variant?: 'default' | 'primary' | 'success' | 'destructive' | 'warning' | 'info'
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'default',
})

const variantClasses = {
  default: 'bg-zinc-100 text-zinc-800 border-zinc-200',
  primary: 'bg-zinc-900 text-zinc-50 border-zinc-950',
  success: 'bg-emerald-50 text-emerald-700 border-emerald-250',
  destructive: 'bg-rose-50 text-rose-700 border-rose-250',
  warning: 'bg-amber-50 text-amber-700 border-amber-250',
  info: 'bg-blue-50 text-blue-700 border-blue-250',
}

const classes = computed(() => {
  return [
    'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border transition-colors',
    variantClasses[props.variant]
  ].join(' ')
})
</script>

<template>
  <span :class="classes">
    <slot />
  </span>
</template>
