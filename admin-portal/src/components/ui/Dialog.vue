<script setup lang="ts">
import { onMounted, onUnmounted, watch } from 'vue'

interface Props {
  isOpen: boolean
  title?: string
  size?: 'sm' | 'md' | 'lg' | 'xl'
}

const props = withDefaults(defineProps<Props>(), {
  isOpen: false,
  title: '',
  size: 'md',
})

const emit = defineEmits<{
  (e: 'close'): void
}>()

const handleClose = () => {
  emit('close')
}

// Lock scroll when dialog is open
watch(
  () => props.isOpen,
  (open) => {
    if (open) {
      document.body.style.overflow = 'hidden'
    } else {
      document.body.style.overflow = ''
    }
  }
)

const handleKeyDown = (e: KeyboardEvent) => {
  if (e.key === 'Escape' && props.isOpen) {
    handleClose()
  }
}

onMounted(() => {
  window.addEventListener('keydown', handleKeyDown)
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeyDown)
  document.body.style.overflow = ''
})

const sizeClasses = {
  sm: 'max-w-sm',
  md: 'max-w-md',
  lg: 'max-w-lg',
  xl: 'max-w-xl',
}
</script>

<template>
  <Teleport to="body">
    <div
      v-if="isOpen"
      class="fixed inset-0 z-50 flex items-center justify-center p-4"
    >
      <!-- Backdrop -->
      <div
        class="fixed inset-0 bg-black/40 transition-opacity"
        @click="handleClose"
      />

      <!-- Content -->
      <div
        class="relative w-full bg-white rounded-lg border border-zinc-200 shadow-lg p-6 overflow-hidden flex flex-col max-h-[90vh] z-10 transition-all transform scale-100"
        :class="sizeClasses[size]"
      >
        <!-- Header -->
        <div class="flex items-center justify-between pb-3 border-b border-zinc-100 mb-4">
          <h3 class="text-lg font-semibold text-zinc-900">{{ title }}</h3>
          <button
            @click="handleClose"
            class="rounded-sm opacity-70 hover:opacity-100 focus:outline-hidden focus:ring-2 focus:ring-zinc-950 p-1 hover:bg-zinc-100 transition-colors cursor-pointer"
          >
            <svg
              class="h-4 w-4"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M6 18L18 6M6 6l12 12"
              />
            </svg>
          </button>
        </div>

        <!-- Body -->
        <div class="overflow-y-auto flex-1 text-sm text-zinc-600 space-y-4 pr-1">
          <slot />
        </div>

        <!-- Footer -->
        <div
          v-if="$slots.footer"
          class="flex items-center justify-end space-x-2 pt-4 border-t border-zinc-100 mt-4"
        >
          <slot name="footer" />
        </div>
      </div>
    </div>
  </Teleport>
</template>
