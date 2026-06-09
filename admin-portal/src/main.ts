import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { VueQueryPlugin } from '@tanstack/vue-query'
import { router } from './router'
import { useAuthStore } from './stores/auth'
import App from './App.vue'
import './assets/main.css'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(router)
app.use(VueQueryPlugin)

// Initialize the user session from localStorage before mount
const authStore = useAuthStore()
authStore.initialize().then(() => {
  app.mount('#app')
})

