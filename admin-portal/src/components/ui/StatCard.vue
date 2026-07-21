<script setup lang="ts">
import { computed } from 'vue'
import { TrendingUp, TrendingDown } from 'lucide-vue-next'

interface Props {
  title: string
  value: string | number
  subtitle?: string
  trend?: {
    value: number
    isPositive: boolean
  }
  sparklineData?: number[]
  icon?: any
  iconClass?: string
}

const props = withDefaults(defineProps<Props>(), {
  iconClass: 'text-zinc-650 bg-zinc-50 border-zinc-200',
})

// Generate SVG path for sparklineData
const sparklinePath = computed(() => {
  if (!props.sparklineData || props.sparklineData.length < 2) return ''
  const data = props.sparklineData
  const width = 100
  const height = 30
  const padding = 2
  
  const min = Math.min(...data)
  const max = Math.max(...data)
  const range = max - min === 0 ? 1 : max - min
  
  const points = data.map((val, index) => {
    const x = (index / (data.length - 1)) * (width - padding * 2) + padding
    const y = height - ((val - min) / range) * (height - padding * 2) - padding
    return `${x.toFixed(1)},${y.toFixed(1)}`
  })
  
  return `M ${points.join(' L ')}`
})
</script>

<template>
  <div class="rounded-xl border border-zinc-200 bg-white text-zinc-950 shadow-premium p-6 hover:shadow-premium-lg transition-all duration-300 hover-slide-up select-none">
    <div class="flex items-start justify-between">
      <div class="space-y-2">
        <span class="text-xs font-semibold uppercase tracking-wider text-zinc-400 font-display block">
          {{ title }}
        </span>
        <div class="text-3xl font-extrabold tracking-tight text-zinc-900 font-display">
          {{ value }}
        </div>
      </div>
      
      <!-- Icon Container -->
      <div v-if="icon" class="p-2.5 rounded-lg border flex items-center justify-center transition-colors" :class="iconClass">
        <component :is="icon" class="h-5 w-5 shrink-0" />
      </div>
    </div>

    <!-- Extra metadata footer -->
    <div class="flex items-end justify-between mt-4">
      <div class="space-y-1">
        <!-- Trend tag -->
        <div v-if="trend" class="inline-flex items-center gap-1 text-xs font-bold font-sans">
          <span
            class="flex items-center gap-0.5 px-2 py-0.5 rounded-full border"
            :class="
              trend.isPositive
                ? 'bg-emerald-50 text-emerald-700 border-emerald-250'
                : 'bg-rose-50 text-rose-700 border-rose-250'
            "
          >
            <TrendingUp v-if="trend.isPositive" class="h-3 w-3 shrink-0" />
            <TrendingDown v-else class="h-3 w-3 shrink-0" />
            {{ trend.value }}%
          </span>
          <span class="text-zinc-400 font-medium">vs last month</span>
        </div>
        <p v-else-if="subtitle" class="text-xs font-medium text-zinc-550">
          {{ subtitle }}
        </p>
      </div>

      <!-- Sparkline SVG -->
      <div v-if="sparklineData && sparklineData.length >= 2" class="w-[100px] h-[30px] overflow-visible">
        <svg class="w-full h-full overflow-visible" viewBox="0 0 100 30">
          <path
            :d="sparklinePath"
            fill="none"
            :stroke="trend?.isPositive ?? true ? '#10b981' : '#f43f5e'"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
          />
        </svg>
      </div>
    </div>
  </div>
</template>
