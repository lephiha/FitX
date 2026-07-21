<script setup lang="ts">
import { computed } from 'vue'
import { ArrowUp, ArrowDown, ArrowUpDown } from 'lucide-vue-next'
import SkeletonTable from './SkeletonTable.vue'
import EmptyState from './EmptyState.vue'

interface Column {
  key: string
  label: string
  sortable?: boolean
  align?: 'left' | 'center' | 'right'
  class?: string
}

interface Props {
  columns: Column[]
  items: any[]
  isLoading?: boolean
  sortBy?: string
  sortOrder?: 'asc' | 'desc'
  searchQuery?: string
  selectable?: boolean
  selectedKeys?: any[] // List of item ids
  emptyTitle?: string
  emptyDescription?: string
}

const props = withDefaults(defineProps<Props>(), {
  isLoading: false,
  sortBy: '',
  sortOrder: 'desc',
  searchQuery: '',
  selectable: false,
  selectedKeys: () => [],
  emptyTitle: 'No Records Found',
  emptyDescription: 'Try broadening your filters or parameters.',
})

const emit = defineEmits<{
  (e: 'sort', key: string): void
  (e: 'rowClick', item: any): void
  (e: 'selectionChange', keys: any[]): void
}>()

// Highlight query matches in text
const highlightText = (val: any) => {
  if (val === null || val === undefined) return '-'
  const text = String(val)
  if (!props.searchQuery) return text
  
  const escapedQuery = props.searchQuery.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&')
  const reg = new RegExp(`(${escapedQuery})`, 'gi')
  return text.replace(reg, '<mark class="bg-amber-100 text-amber-900 rounded-sm font-semibold px-0.5">$1</mark>')
}

// Select all helper
const isAllSelected = computed(() => {
  if (props.items.length === 0) return false
  return props.items.every(item => props.selectedKeys.includes(item.id))
})

const handleSelectAll = (e: Event) => {
  const checked = (e.target as HTMLInputElement).checked
  if (checked) {
    const allIds = props.items.map(item => item.id).filter(id => id !== undefined)
    emit('selectionChange', allIds)
  } else {
    emit('selectionChange', [])
  }
}

const handleSelectRow = (itemId: any, e: Event) => {
  const checked = (e.target as HTMLInputElement).checked
  let updated = [...props.selectedKeys]
  if (checked) {
    if (!updated.includes(itemId)) {
      updated.push(itemId)
    }
  } else {
    updated = updated.filter(id => id !== itemId)
  }
  emit('selectionChange', updated)
}

const handleHeaderClick = (col: Column) => {
  if (col.sortable) {
    emit('sort', col.key)
  }
}

const handleRowKeyDown = (item: any, e: KeyboardEvent) => {
  if (e.key === 'Enter' || e.key === ' ') {
    e.preventDefault()
    emit('rowClick', item)
  }
}
</script>

<template>
  <div class="relative w-full rounded-xl border border-zinc-200 bg-white shadow-premium overflow-hidden select-none">
    <!-- Responsive scroll wrapper -->
    <div class="overflow-x-auto w-full max-h-[600px] overflow-y-auto">
      <table class="w-full text-left border-collapse min-w-[600px]">
        <!-- Table Head -->
        <thead class="bg-zinc-50/70 border-b border-zinc-200 text-zinc-500 font-semibold text-[10px] uppercase tracking-wider sticky top-0 z-10 backdrop-blur-md">
          <tr>
            <!-- Selection Checkbox -->
            <th v-if="selectable" class="px-6 py-3.5 w-12 text-center">
              <input
                type="checkbox"
                :checked="isAllSelected"
                @change="handleSelectAll"
                class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-950 h-4 w-4 cursor-pointer"
              />
            </th>

            <!-- Columns headers -->
            <th
              v-for="col in columns"
              :key="col.key"
              @click="handleHeaderClick(col)"
              :class="[
                'px-6 py-3.5 select-none font-bold text-zinc-550',
                col.sortable ? 'cursor-pointer hover:bg-zinc-100 hover:text-zinc-900 transition-colors' : '',
                col.align === 'center' ? 'text-center' : col.align === 'right' ? 'text-right' : '',
                col.class || ''
              ]"
            >
              <div class="inline-flex items-center gap-1.5 justify-start" :class="{ 'mx-auto justify-center': col.align === 'center', 'ml-auto justify-end': col.align === 'right' }">
                <span>{{ col.label }}</span>
                <!-- Sorting icons -->
                <span v-if="col.sortable" class="text-zinc-400">
                  <template v-if="sortBy === col.key">
                    <ArrowUp v-if="sortOrder === 'asc'" class="h-3.5 w-3.5 text-zinc-900 shrink-0" />
                    <ArrowDown v-else class="h-3.5 w-3.5 text-zinc-900 shrink-0" />
                  </template>
                  <ArrowUpDown v-else class="h-3 w-3 shrink-0 opacity-40 group-hover:opacity-100" />
                </span>
              </div>
            </th>
          </tr>
        </thead>

        <!-- Table Body -->
        <tbody class="divide-y divide-zinc-200 text-sm text-zinc-900 font-sans">
          <!-- Loading skeleton state -->
          <tr v-if="isLoading">
            <td :colspan="columns.length + (selectable ? 1 : 0)" class="p-0">
              <SkeletonTable :columnsCount="columns.length" :rowsCount="5" class="border-0 shadow-none rounded-none" />
            </td>
          </tr>

          <!-- Empty data state -->
          <tr v-else-if="items.length === 0">
            <td :colspan="columns.length + (selectable ? 1 : 0)" class="p-0">
              <EmptyState :title="emptyTitle" :description="emptyDescription" class="border-0 shadow-none rounded-none" />
            </td>
          </tr>

          <!-- Normal Data Rows -->
          <tr
            v-else
            v-for="item in items"
            :key="item.id"
            @click="emit('rowClick', item)"
            @keydown="handleRowKeyDown(item, $event)"
            tabindex="0"
            class="hover:bg-zinc-50/70 active:bg-zinc-100/50 transition-colors cursor-pointer group focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-zinc-950 focus-visible:bg-zinc-50/50"
          >
            <!-- Select checkbox cell -->
            <td v-if="selectable" class="px-6 py-4 text-center" @click.stop>
              <input
                type="checkbox"
                :checked="selectedKeys.includes(item.id)"
                @change="handleSelectRow(item.id, $event)"
                class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-950 h-4 w-4 cursor-pointer"
              />
            </td>

            <!-- Cell data columns -->
            <td
              v-for="col in columns"
              :key="col.key"
              :class="[
                'px-6 py-4 font-sans text-zinc-700 font-medium group-hover:text-zinc-900 transition-colors truncate max-w-[280px]',
                col.align === 'center' ? 'text-center' : col.align === 'right' ? 'text-right' : '',
                col.class || ''
              ]"
            >
              <!-- Cell custom render slots -->
              <slot :name="`cell(${col.key})`" :item="item" :value="item[col.key]">
                <span v-html="highlightText(item[col.key])" />
              </slot>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
