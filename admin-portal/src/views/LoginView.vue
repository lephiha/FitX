<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuth } from '@/composables/useAuth'
import AuthLayout from '@/layouts/AuthLayout.vue'
import Input from '@/components/ui/Input.vue'
import Button from '@/components/ui/Button.vue'

const router = useRouter()
const { login, isLoggingIn } = useAuth()

const email = ref('')
const password = ref('')
const errorMessage = ref('')

const handleSubmit = async () => {
  errorMessage.value = ''
  try {
    await login({
      email: email.value,
      password: password.value,
    })
    router.push({ name: 'Dashboard' })
  } catch (err: any) {
    console.error('Login error', err)
    errorMessage.value =
      err.response?.data?.message || 'Invalid email or password. Please try again.'
  }
}
</script>

<template>
  <AuthLayout>
    <form class="space-y-6" @submit.prevent="handleSubmit">
      <div v-if="errorMessage" class="rounded-md bg-red-50 p-4 border border-red-200">
        <div class="flex">
          <div class="text-sm font-medium text-red-800">
            {{ errorMessage }}
          </div>
        </div>
      </div>

      <Input
        label="Email address"
        type="email"
        placeholder="you@example.com"
        v-model="email"
        required
      />

      <Input
        label="Password"
        type="password"
        placeholder="••••••••"
        v-model="password"
        required
      />

      <div>
        <Button
          type="submit"
          class="w-full"
          :loading="isLoggingIn"
        >
          Sign in
        </Button>
      </div>
    </form>
  </AuthLayout>
</template>
