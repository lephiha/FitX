<script setup lang="ts">
import { computed } from 'vue'
import Button from './Button.vue'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'

interface Props {
  page: number
  lastPage: number
  total?: number
}

const props = withDefaults(defineProps<Props>(), {
  total: 0,
})

const emit = defineEmits<{
  (e: 'update:page', val: number): void
}>()

const infoText = computed(() => {
  return `Page ${props.page} of ${props.lastPage} (Total: ${props.total})`
})

const handlePrev = () => {
  if (props.page > 1) {
    emit('update:page', props.page - 1)
  }
}

const handleNext = () => {
  if (props.page < props.lastPage) {
    emit('update:page', props.page + 1)
  }
}
</script>

<template>
  <div v-if="lastPage > 1" class="flex justify-between items-center text-sm text-zinc-500 font-sans mt-4 select-none">
    <div class="font-medium text-zinc-400">
      {{ infoText }}
    </div>
    
    <div class="flex items-center space-x-2">
      <!-- Previous page -->
      <Button
        size="sm"
        variant="outline"
        :disabled="page === 1"
        @click="handlePrev"
        class="h-8 py-0 px-2.5 font-bold transition-all"
      >
        <ChevronLeft class="h-4 w-4 mr-0.5" /> Previous
      </Button>

      <!-- Next page -->
      <Button
        size="sm"
        variant="outline"
        :disabled="page === lastPage"
        @click="handleNext"
        class="h-8 py-0 px-2.5 font-bold transition-all"
      >
        Next <ChevronRight class="h-4 w-4 ml-0.5" />
      </Button>
    </div>
  </div>
</template>
