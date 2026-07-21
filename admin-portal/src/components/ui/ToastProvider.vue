<script setup lang="ts">
import { useToastStore } from '@/stores/toast'
import {
  CheckCircle2,
  XCircle,
  AlertTriangle,
  Info,
  Loader2,
  X
} from 'lucide-vue-next'

const toastStore = useToastStore()
</script>

<template>
  <Teleport to="body">
    <div
      class="fixed bottom-4 right-4 z-55 flex flex-col gap-2 w-full max-w-sm pointer-events-none"
    >
      <TransitionGroup
        enter-active-class="transform ease-out duration-300 transition"
        enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
        enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
        leave-active-class="transition ease-in duration-200"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
      >
        <div
          v-for="toast in toastStore.toasts"
          :key="toast.id"
          class="pointer-events-auto flex items-start gap-3 w-full bg-white/95 backdrop-blur-md rounded-xl border border-zinc-200/80 shadow-premium p-4 select-none"
        >
          <!-- Icons based on type -->
          <div class="shrink-0 mt-0.5">
            <CheckCircle2 v-if="toast.type === 'success'" class="h-5 w-5 text-emerald-600" />
            <XCircle v-else-if="toast.type === 'error'" class="h-5 w-5 text-rose-600" />
            <AlertTriangle v-else-if="toast.type === 'warning'" class="h-5 w-5 text-amber-600" />
            <Loader2 v-else-if="toast.type === 'loading'" class="h-5 w-5 text-zinc-900 animate-spin" />
            <Info v-else class="h-5 w-5 text-zinc-500" />
          </div>

          <!-- Message content -->
          <div class="flex-1 text-sm font-medium text-zinc-800 break-words leading-snug">
            {{ toast.message }}
          </div>

          <!-- Close button (Only show if not loading) -->
          <button
            v-if="toast.type !== 'loading'"
            @click="toastStore.remove(toast.id)"
            class="shrink-0 rounded-md text-zinc-400 hover:text-zinc-650 hover:bg-zinc-50 p-0.5 transition-colors cursor-pointer"
          >
            <X class="h-4 w-4" />
          </button>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>
