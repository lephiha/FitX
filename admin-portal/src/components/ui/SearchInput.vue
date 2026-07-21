<script setup lang="ts">
import { useId } from 'vue'
import { Search, X } from 'lucide-vue-next'

interface Props {
  modelValue?: string
  placeholder?: string
  id?: string
  disabled?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  modelValue: '',
  placeholder: 'Search...',
  disabled: false,
})

const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void
}>()

const inputId = props.id || useId()

const handleInput = (event: Event) => {
  const target = event.target as HTMLInputElement
  emit('update:modelValue', target.value)
}

const handleClear = () => {
  emit('update:modelValue', '')
}
</script>

<template>
  <div class="relative w-64 select-none">
    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-zinc-400">
      <Search class="h-4 w-4 shrink-0" />
    </span>
    <input
      :id="inputId"
      type="text"
      :value="modelValue"
      :placeholder="placeholder"
      :disabled="disabled"
      @input="handleInput"
      @keydown.esc="handleClear"
      class="pl-9 pr-8 h-9 w-full rounded-md border border-zinc-200 bg-white text-sm focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 disabled:opacity-50 disabled:cursor-not-allowed shadow-xs transition-colors"
    />
    <button
      v-if="modelValue"
      type="button"
      @click="handleClear"
      class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-zinc-400 hover:text-zinc-650 cursor-pointer"
    >
      <X class="h-4 w-4" />
    </button>
  </div>
</template>
