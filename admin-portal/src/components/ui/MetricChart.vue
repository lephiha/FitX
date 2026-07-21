<script setup lang="ts">
import { computed } from 'vue'

interface Props {
  type: 'line' | 'bar' | 'donut'
  data: number[] | { label: string, value: number, color?: string }[]
  labels?: string[]
  height?: number
}

const props = withDefaults(defineProps<Props>(), {
  height: 220,
  labels: () => [],
})

// Normalize data input
const normalizedData = computed(() => {
  if (Array.isArray(props.data)) {
    return props.data.map((item, idx) => {
      if (typeof item === 'number') {
        return {
          label: props.labels[idx] || `Point ${idx + 1}`,
          value: item,
          color: getRandomColor(idx),
        }
      }
      return {
        label: item.label,
        value: item.value,
        color: item.color || getRandomColor(idx),
      }
    })
  }
  return []
})

// Generate color palette
function getRandomColor(idx: number): string {
  const colors = [
    '#3b82f6', // blue
    '#10b981', // emerald
    '#6366f1', // indigo
    '#f59e0b', // amber
    '#ec4899', // pink
    '#8b5cf6', // purple
    '#ef4444', // red
  ]
  return colors[idx % colors.length]
}

// Line and Bar chart math
const maxVal = computed(() => {
  const values = normalizedData.value.map((d) => d.value)
  if (values.length === 0) return 1
  const max = Math.max(...values)
  return max === 0 ? 1 : max
})

// SVG Dimensions
const paddingX = 40
const paddingY = 30
const svgWidth = 500

// Line path generator
const linePath = computed(() => {
  const data = normalizedData.value
  if (data.length < 2) return ''
  
  const width = svgWidth - paddingX * 2
  const height = props.height - paddingY * 2
  
  const points = data.map((d, index) => {
    const x = paddingX + (index / (data.length - 1)) * width
    const y = props.height - paddingY - (d.value / maxVal.value) * height
    return `${x.toFixed(1)},${y.toFixed(1)}`
  })
  
  return `M ${points.join(' L ')}`
})

// Area path for gradient fill under the line
const areaPath = computed(() => {
  const data = normalizedData.value
  if (data.length < 2) return ''
  
  const width = svgWidth - paddingX * 2
  const height = props.height - paddingY * 2
  
  const points = data.map((d, index) => {
    const x = paddingX + (index / (data.length - 1)) * width
    const y = props.height - paddingY - (d.value / maxVal.value) * height
    return `${x.toFixed(1)},${y.toFixed(1)}`
  })

  const firstX = paddingX
  const lastX = paddingX + width
  const bottomY = props.height - paddingY
  
  return `M ${firstX},${bottomY} L ${points.join(' L ')} L ${lastX},${bottomY} Z`
})

// Data points for Line chart nodes
const linePoints = computed(() => {
  const data = normalizedData.value
  const width = svgWidth - paddingX * 2
  const height = props.height - paddingY * 2
  
  return data.map((d, index) => {
    const x = paddingX + (index / (data.length - 1)) * width
    const y = props.height - paddingY - (d.value / maxVal.value) * height
    return {
      x,
      y,
      value: d.value,
      label: d.label,
    }
  })
})

// Bar coordinates generator
const barCoords = computed(() => {
  const data = normalizedData.value
  const width = svgWidth - paddingX * 2
  const height = props.height - paddingY * 2
  
  const barCount = data.length
  const totalSpacing = width * 0.4
  const totalBarWidth = width * 0.6
  const barWidth = totalBarWidth / (barCount || 1)
  const spacing = totalSpacing / (barCount + 1 || 1)
  
  return data.map((d, index) => {
    const x = paddingX + spacing + index * (barWidth + spacing)
    const barHeight = (d.value / maxVal.value) * height
    const y = props.height - paddingY - barHeight
    
    return {
      x,
      y,
      w: barWidth,
      h: Math.max(barHeight, 2), // Keep at least 2px height
      value: d.value,
      label: d.label,
      color: d.color,
    }
  })
})

// Donut Chart logic
const donutSlices = computed(() => {
  const data = normalizedData.value
  const total = data.reduce((sum, item) => sum + item.value, 0)
  if (total === 0) {
    return data.map((d) => ({
      ...d,
      percentage: 0,
      strokeDasharray: '0 376.9',
      strokeDashoffset: '0',
    }))
  }
  
  const radius = 60
  const circumference = 2 * Math.PI * radius // ~376.99
  let accumulatedVal = 0
  
  return data.map((d) => {
    const percentage = d.value / total
    const strokeDasharray = `${(percentage * circumference).toFixed(1)} ${circumference.toFixed(1)}`
    const strokeDashoffset = `-${(accumulatedVal / total * circumference).toFixed(1)}`
    
    accumulatedVal += d.value
    
    return {
      ...d,
      percentage: Math.round(percentage * 100),
      strokeDasharray,
      strokeDashoffset,
    }
  })
})
</script>

<template>
  <div class="w-full flex flex-col font-sans select-none">
    <!-- SVG Viewport for Line / Bar -->
    <div v-if="type === 'line' || type === 'bar'" class="relative w-full overflow-hidden">
      <svg class="w-full h-full overflow-visible" :viewBox="`0 0 500 ${height}`" style="max-height: 100%;">
        <!-- Grid Lines -->
        <g stroke="#f4f4f5" stroke-width="1">
          <line :x1="paddingX" :y1="paddingY" :x2="svgWidth - paddingX" :y2="paddingY" stroke-dasharray="3,3" />
          <line :x1="paddingX" :y1="paddingY + (height - paddingY * 2) / 2" :x2="svgWidth - paddingX" :y2="paddingY + (height - paddingY * 2) / 2" stroke-dasharray="3,3" />
          <line :x1="paddingX" :y1="height - paddingY" :x2="svgWidth - paddingX" :y2="height - paddingY" />
        </g>

        <!-- Y Axis Labels -->
        <g class="text-[10px] fill-zinc-400 font-medium" text-anchor="end">
          <text :x="paddingX - 8" :y="paddingY + 4">{{ Math.round(maxVal) }}</text>
          <text :x="paddingX - 8" :y="paddingY + (height - paddingY * 2) / 2 + 4">{{ Math.round(maxVal / 2) }}</text>
          <text :x="paddingX - 8" :y="height - paddingY + 4">0</text>
        </g>

        <!-- LINE CHART RENDERING -->
        <template v-if="type === 'line'">
          <!-- Area under line -->
          <defs>
            <linearGradient id="area-grad" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.15" />
              <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.0" />
            </linearGradient>
          </defs>
          <path :d="areaPath" fill="url(#area-grad)" />

          <!-- Curve path -->
          <path :d="linePath" fill="none" stroke="#3b82f6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />

          <!-- Nodes / Points -->
          <g>
            <g v-for="(pt, idx) in linePoints" :key="idx" class="group/node">
              <circle
                :cx="pt.x"
                :cy="pt.y"
                r="4.5"
                fill="#ffffff"
                stroke="#3b82f6"
                stroke-width="2.5"
                class="transition-all duration-250 cursor-pointer group-hover/node:r-6"
              />
              <title>{{ pt.label }}: {{ pt.value }}</title>
            </g>
          </g>
        </template>

        <!-- BAR CHART RENDERING -->
        <template v-if="type === 'bar'">
          <g v-for="(bar, idx) in barCoords" :key="idx" class="group/bar">
            <!-- Animated bar rect -->
            <rect
              :x="bar.x"
              :y="bar.y"
              :width="bar.w"
              :height="bar.h"
              :fill="bar.color"
              rx="4"
              class="transition-all duration-300 hover:opacity-90 cursor-pointer"
            />
            <title>{{ bar.label }}: {{ bar.value }}</title>
          </g>
        </template>

        <!-- X Axis Labels -->
        <g class="text-[10px] fill-zinc-400 font-medium" text-anchor="middle">
          <template v-if="type === 'line'">
            <text
              v-for="(pt, idx) in linePoints"
              :key="idx"
              :x="pt.x"
              :y="height - paddingY + 16"
            >
              {{ pt.label }}
            </text>
          </template>
          <template v-if="type === 'bar'">
            <text
              v-for="(bar, idx) in barCoords"
              :key="idx"
              :x="bar.x + bar.w / 2"
              :y="height - paddingY + 16"
            >
              {{ bar.label }}
            </text>
          </template>
        </g>
      </svg>
    </div>

    <!-- DONUT CHART RENDERING -->
    <div v-else-if="type === 'donut'" class="flex flex-col md:flex-row items-center justify-center gap-8 py-2">
      <!-- Donut Circle SVG -->
      <div class="relative w-40 h-40">
        <svg class="w-full h-full transform -rotate-90" viewBox="0 0 160 160">
          <!-- Back circle ring -->
          <circle
            cx="80"
            cy="80"
            r="60"
            fill="transparent"
            stroke="#f4f4f5"
            stroke-width="20"
          />
          <!-- Donut arc segments -->
          <circle
            v-for="(slice, idx) in donutSlices"
            :key="idx"
            cx="80"
            cy="80"
            r="60"
            fill="transparent"
            :stroke="slice.color"
            stroke-width="20"
            :stroke-dasharray="slice.strokeDasharray"
            :stroke-dashoffset="slice.strokeDashoffset"
            class="transition-all duration-300 cursor-pointer hover:stroke-[22px]"
          >
            <title>{{ slice.label }}: {{ slice.value }} ({{ slice.percentage }}%)</title>
          </circle>
        </svg>
      </div>

      <!-- Legends Table -->
      <div class="flex-1 space-y-2 max-w-[240px]">
        <div
          v-for="(slice, idx) in donutSlices"
          :key="idx"
          class="flex items-center justify-between text-xs font-semibold text-zinc-650 p-1.5 rounded-md hover:bg-zinc-50 transition-colors"
        >
          <div class="flex items-center space-x-2">
            <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ backgroundColor: slice.color }" />
            <span class="truncate font-sans max-w-[120px]">{{ slice.label }}</span>
          </div>
          <span class="font-mono text-zinc-900">{{ slice.value }} ({{ slice.percentage }}%)</span>
        </div>
      </div>
    </div>
  </div>
</template>
