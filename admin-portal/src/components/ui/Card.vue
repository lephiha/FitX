<script setup lang="ts">
interface Props {
  title?: string
  description?: string
}

defineProps<Props>()
</script>

<template>
  <div class="rounded-lg border border-zinc-200 bg-white text-zinc-950 shadow-xs">
    <div v-if="title || description || $slots.header" class="flex flex-col space-y-1.5 p-6 pb-4">
      <slot name="header">
        <h3 v-if="title" class="text-sm font-medium tracking-tight text-zinc-500">{{ title }}</h3>
        <p v-if="description" class="text-xs text-zinc-400">{{ description }}</p>
      </slot>
    </div>
    <div class="p-6 pt-0">
      <slot />
    </div>
    <div v-if="$slots.footer" class="flex items-center p-6 pt-0 border-t border-zinc-100">
      <slot name="footer" />
    </div>
  </div>
</template>
