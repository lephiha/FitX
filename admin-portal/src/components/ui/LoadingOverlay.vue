<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next'

interface Props {
  visible: boolean
  message?: string
}

withDefaults(defineProps<Props>(), {
  visible: false,
  message: 'Saving changes...',
})
</script>

<template>
  <div
    v-if="visible"
    class="absolute inset-0 bg-white/80 backdrop-blur-xs z-30 flex flex-col items-center justify-center gap-2.5 select-none transition-all duration-300 rounded-xl"
  >
    <Loader2 class="h-8 w-8 text-zinc-900 animate-spin shrink-0" />
    <p v-if="message" class="text-sm font-semibold text-zinc-800 font-sans tracking-wide">
      {{ message }}
    </p>
  </div>
</template>
