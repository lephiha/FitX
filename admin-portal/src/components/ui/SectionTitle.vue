<script setup lang="ts">
interface Props {
  title: string
  description?: string
}

defineProps<Props>()
</script>

<template>
  <div class="space-y-1 pb-2 border-b border-zinc-100">
    <h3 class="text-sm font-semibold uppercase tracking-wider text-zinc-400 font-display">
      {{ title }}
    </h3>
    <p v-if="description" class="text-xs text-zinc-500 font-sans">
      {{ description }}
    </p>
  </div>
</template>
