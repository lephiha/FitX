<script setup lang="ts">
interface Props {
  title?: string
}

defineProps<Props>()
</script>

<template>
  <section class="bg-white border border-zinc-200 rounded-xl shadow-premium p-6 overflow-hidden">
    <div v-if="title || $slots.header" class="pb-4 border-b border-zinc-100 mb-5">
      <slot name="header">
        <h2 class="text-lg font-semibold text-zinc-900 font-display">
          {{ title }}
        </h2>
      </slot>
    </div>
    <div class="space-y-4">
      <slot />
    </div>
  </section>
</template>
