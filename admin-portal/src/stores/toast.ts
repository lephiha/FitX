import { ref } from 'vue'
import { defineStore } from 'pinia'

export interface Toast {
  id: string
  type: 'success' | 'error' | 'warning' | 'info' | 'loading'
  message: string
  duration?: number
}

export const useToastStore = defineStore('toast', () => {
  const toasts = ref<Toast[]>([])
  const maxToasts = 5

  const add = (message: string, type: Toast['type'] = 'info', duration = 4000) => {
    const id = Math.random().toString(36).substring(2, 9)
    const newToast: Toast = { id, type, message, duration }

    // Enforce maximum visible toasts count
    if (toasts.value.length >= maxToasts) {
      toasts.value.shift()
    }

    toasts.value.push(newToast)

    if (type !== 'loading' && duration > 0) {
      setTimeout(() => {
        remove(id)
      }, duration)
    }

    return id
  }

  const remove = (id: string) => {
    toasts.value = toasts.value.filter((t) => t.id !== id)
  }

  const success = (message: string, duration?: number) => add(message, 'success', duration)
  const error = (message: string, duration?: number) => add(message, 'error', duration)
  const warning = (message: string, duration?: number) => add(message, 'warning', duration)
  const info = (message: string, duration?: number) => add(message, 'info', duration)
  
  const loading = (message: string) => {
    const id = add(message, 'loading', 0)
    return {
      id,
      close: () => remove(id),
      success: (msg: string) => {
        remove(id)
        success(msg)
      },
      error: (msg: string) => {
        remove(id)
        error(msg)
      }
    }
  }

  return {
    toasts,
    add,
    remove,
    success,
    error,
    warning,
    info,
    loading
  }
})
