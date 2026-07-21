<script setup lang="ts">
interface Props {
  columnsCount: number
  rowsCount?: number
}

withDefaults(defineProps<Props>(), {
  rowsCount: 5,
})
</script>

<template>
  <div class="bg-white border border-zinc-200 rounded-xl overflow-hidden shadow-premium animate-pulse select-none">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="bg-zinc-50 border-b border-zinc-200">
          <th v-for="c in columnsCount" :key="c" class="px-6 py-4">
            <div class="h-4 bg-zinc-200 rounded w-16"></div>
          </th>
        </tr>
      </thead>
      <tbody class="divide-y divide-zinc-200">
        <tr v-for="r in rowsCount" :key="r" class="hover:bg-zinc-50/50">
          <td v-for="c in columnsCount" :key="c" class="px-6 py-4">
            <div class="h-4 bg-zinc-100 rounded" :style="{ width: `${40 + (c * r % 7) * 10}%` }"></div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
