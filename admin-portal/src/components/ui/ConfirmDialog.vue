<script setup lang="ts">
import Dialog from './Dialog.vue'
import Button from './Button.vue'

interface Props {
  isOpen: boolean
  title?: string
  message: string
  confirmText?: string
  cancelText?: string
  variant?: 'primary' | 'destructive'
  loading?: boolean
}

withDefaults(defineProps<Props>(), {
  title: 'Are you sure?',
  confirmText: 'Confirm',
  cancelText: 'Cancel',
  variant: 'primary',
  loading: false,
})

const emit = defineEmits<{
  (e: 'confirm'): void
  (e: 'close'): void
}>()
</script>

<template>
  <Dialog :isOpen="isOpen" :title="title" @close="emit('close')" size="sm">
    <div class="space-y-3 font-sans">
      <p class="text-sm text-zinc-650 leading-relaxed">
        {{ message }}
      </p>
    </div>
    <template #footer>
      <Button
        variant="outline"
        @click="emit('close')"
        :disabled="loading"
        class="mr-2 h-9 text-sm"
      >
        {{ cancelText }}
      </Button>
      <Button
        :variant="variant"
        @click="emit('confirm')"
        :loading="loading"
        class="h-9 text-sm"
      >
        {{ confirmText }}
      </Button>
    </template>
  </Dialog>
</template>
