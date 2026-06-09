<script setup lang="ts">
import { ref } from 'vue'
import { useUsers } from '@/composables/useUsers'
import AdminLayout from '@/layouts/AdminLayout.vue'
import Input from '@/components/ui/Input.vue'
import Button from '@/components/ui/Button.vue'
import Dialog from '@/components/ui/Dialog.vue'
import type { components } from '@/api/generated'
import { Edit2, Trash2, Plus, Search, Key, ShieldCheck, ShieldAlert } from 'lucide-vue-next'

type User = components['schemas']['User']

const {
  users,
  meta,
  branches,
  isLoading,
  search,
  role,
  branchId,
  page,
  createUser,
  isCreating,
  updateUser,
  isUpdating,
  deleteUser,
  activateUser,
  deactivateUser,
  resetUserPassword,
} = useUsers()

// Dialog states
const isFormOpen = ref(false)
const dialogTitle = ref('Add User')
const editingUserId = ref<string | null>(null)

// Form fields
const email = ref('')
const password = ref('')
const name = ref('')
const phone = ref('')
const userRole = ref<'super_admin' | 'manager' | 'coach' | 'member'>('member')
const userStatus = ref<'active' | 'inactive' | 'suspended'>('active')
const userBranchId = ref<string>('')
const formErrors = ref<Record<string, string>>({})

// Password reset states
const isResetOpen = ref(false)
const resetUserId = ref<string | null>(null)
const resetPasswordVal = ref('')
const resetError = ref('')
const isResettingPass = ref(false)

const openAddModal = () => {
  editingUserId.value = null
  dialogTitle.value = 'Add User'
  email.value = ''
  password.value = ''
  name.value = ''
  phone.value = ''
  userRole.value = 'member'
  userStatus.value = 'active'
  userBranchId.value = ''
  formErrors.value = {}
  isFormOpen.value = true
}

const openEditModal = (user: User) => {
  editingUserId.value = user.id || null
  dialogTitle.value = 'Edit User'
  email.value = user.email || ''
  password.value = ''
  name.value = user.name || ''
  phone.value = user.phone || ''
  userRole.value = (user.role as any) || 'member'
  userStatus.value = (user.status as any) || 'active'
  userBranchId.value = user.branch_id || ''
  formErrors.value = {}
  isFormOpen.value = true
}

const openResetModal = (user: User) => {
  resetUserId.value = user.id || null
  resetPasswordVal.value = ''
  resetError.value = ''
  isResetOpen.value = true
}

const handleSave = async () => {
  formErrors.value = {}
  
  try {
    if (editingUserId.value) {
      const payload = {
        email: email.value,
        password: password.value || null,
        name: name.value,
        phone: phone.value,
        role: userRole.value,
        status: userStatus.value,
        branch_id: userBranchId.value || null,
      }
      await updateUser({ id: editingUserId.value, payload })
    } else {
      const payload = {
        email: email.value,
        password: password.value,
        name: name.value,
        phone: phone.value,
        role: userRole.value,
        status: userStatus.value,
        branch_id: userBranchId.value || null,
      }
      await createUser(payload)
    }
    isFormOpen.value = false
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      const apiErrors = err.response.data.errors
      Object.keys(apiErrors).forEach((key) => {
        formErrors.value[key] = apiErrors[key][0]
      })
    } else {
      alert(err.response?.data?.message || 'Failed to save user')
    }
  }
}

const handleDelete = async (id: string) => {
  if (confirm('Are you sure you want to delete this user account?')) {
    try {
      await deleteUser(id)
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to delete user')
    }
  }
}

const handleToggleStatus = async (user: User) => {
  try {
    if (user.status === 'active') {
      await deactivateUser(user.id!)
    } else {
      await activateUser(user.id!)
    }
  } catch (err: any) {
    alert(err.response?.data?.message || 'Failed to update user status')
  }
}

const handleResetPassword = async () => {
  if (!resetPasswordVal.value || resetPasswordVal.value.length < 6) {
    resetError.value = 'Password must be at least 6 characters.'
    return
  }

  isResettingPass.value = true
  try {
    await resetUserPassword({ id: resetUserId.value!, password: resetPasswordVal.value })
    isResetOpen.value = false
  } catch (err: any) {
    resetError.value = err.response?.data?.message || 'Failed to reset password.'
  } finally {
    isResettingPass.value = false
  }
}
</script>

<template>
  <AdminLayout>
    <div class="space-y-4">
      <!-- Toolbar Filters -->
      <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center space-x-2 flex-1 min-w-[300px]">
          <div class="relative w-64">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-zinc-400">
              <Search class="h-4 w-4" />
            </span>
            <input
              v-model="search"
              type="text"
              placeholder="Search users..."
              class="pl-9 pr-4 py-1.5 h-9 w-full rounded-md border border-zinc-200 bg-white text-sm focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
            />
          </div>
          <!-- Role filter -->
          <select
            v-model="role"
            class="h-9 rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
          >
            <option :value="undefined">All Roles</option>
            <option value="super_admin">Super Admin</option>
            <option value="manager">Manager</option>
            <option value="coach">Coach</option>
            <option value="member">Member</option>
          </select>
          <!-- Branch filter -->
          <select
            v-model="branchId"
            class="h-9 rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
          >
            <option :value="undefined">All Branches</option>
            <option v-for="branch in branches" :key="branch.id" :value="branch.id">
              {{ branch.name }}
            </option>
          </select>
        </div>
        <Button @click="openAddModal" class="h-9">
          <Plus class="h-4 w-4 mr-2" /> Add User
        </Button>
      </div>

      <!-- Table -->
      <div class="bg-white border border-zinc-200 rounded-md overflow-hidden shadow-xs">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-zinc-50 border-b border-zinc-200 text-zinc-500 font-medium text-xs uppercase tracking-wider">
              <th class="px-6 py-3">Name</th>
              <th class="px-6 py-3">Email</th>
              <th class="px-6 py-3">Phone</th>
              <th class="px-6 py-3">Role</th>
              <th class="px-6 py-3">Branch</th>
              <th class="px-6 py-3">Status</th>
              <th class="px-6 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-zinc-200 text-sm text-zinc-900">
            <tr v-if="isLoading">
              <td colspan="7" class="px-6 py-12 text-center text-zinc-400">
                Loading users...
              </td>
            </tr>
            <tr v-else-if="users.length === 0">
              <td colspan="7" class="px-6 py-12 text-center text-zinc-400">
                No users found.
              </td>
            </tr>
            <tr v-for="user in users" :key="user.id" class="hover:bg-zinc-50">
              <td class="px-6 py-4 font-medium">{{ user.name }}</td>
              <td class="px-6 py-4 text-zinc-500">{{ user.email }}</td>
              <td class="px-6 py-4">{{ user.phone }}</td>
              <td class="px-6 py-4 capitalize text-zinc-600">{{ user.role?.replace('_', ' ') }}</td>
              <td class="px-6 py-4 text-zinc-500">
                {{ branches.find(b => b.id === user.branch_id)?.name || '-' }}
              </td>
              <td class="px-6 py-4">
                <span
                  class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border"
                  :class="{
                    'bg-green-50 text-green-700 border-green-200': user.status === 'active',
                    'bg-red-50 text-red-700 border-red-200': user.status === 'inactive' || user.status === 'suspended',
                  }"
                >
                  {{ user.status }}
                </span>
              </td>
              <td class="px-6 py-4 text-right space-x-1">
                <button
                  @click="handleToggleStatus(user)"
                  class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
                  :title="user.status === 'active' ? 'Deactivate' : 'Activate'"
                >
                  <ShieldAlert v-if="user.status === 'active'" class="h-4 w-4 text-amber-500" />
                  <ShieldCheck v-else class="h-4 w-4 text-green-500" />
                </button>
                <button
                  @click="openResetModal(user)"
                  class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
                  title="Reset Password"
                >
                  <Key class="h-4 w-4" />
                </button>
                <button
                  @click="openEditModal(user)"
                  class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
                  title="Edit Account"
                >
                  <Edit2 class="h-4 w-4" />
                </button>
                <button
                  @click="handleDelete(user.id!)"
                  class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-red-600 hover:bg-red-50 transition-colors cursor-pointer"
                  title="Delete Account"
                >
                  <Trash2 class="h-4 w-4" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="meta && meta.last_page! > 1" class="flex justify-between items-center text-sm text-zinc-500">
        <div>Showing page {{ page }} of {{ meta.last_page }} (Total: {{ meta.total }})</div>
        <div class="flex space-x-2">
          <Button size="sm" variant="outline" :disabled="page === 1" @click="page--">
            Previous
          </Button>
          <Button size="sm" variant="outline" :disabled="page === meta.last_page" @click="page++">
            Next
          </Button>
        </div>
      </div>

      <!-- Add / Edit Dialog -->
      <Dialog :isOpen="isFormOpen" :title="dialogTitle" @close="isFormOpen = false" size="md">
        <form @submit.prevent="handleSave" class="space-y-4">
          <Input
            label="Full Name"
            v-model="name"
            required
            placeholder="e.g. John Doe"
            :error="formErrors.name"
          />

          <Input
            label="Email Address"
            type="email"
            v-model="email"
            required
            placeholder="e.g. john@fitx.vn"
            :error="formErrors.email"
          />

          <Input
            v-if="!editingUserId"
            label="Password"
            type="password"
            v-model="password"
            required
            placeholder="••••••••"
            :error="formErrors.password"
          />

          <Input
            label="Phone Number"
            v-model="phone"
            required
            placeholder="e.g. 0901234567"
            :error="formErrors.phone"
          />

          <div class="grid grid-cols-2 gap-4">
            <div class="space-y-1">
              <label class="text-sm font-medium text-zinc-900 block">System Role</label>
              <select
                v-model="userRole"
                class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
              >
                <option value="super_admin">Super Admin</option>
                <option value="manager">Manager</option>
                <option value="coach">Coach</option>
                <option value="member">Member</option>
              </select>
            </div>

            <div class="space-y-1">
              <label class="text-sm font-medium text-zinc-900 block">Status</label>
              <select
                v-model="userStatus"
                class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
              >
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="suspended">Suspended</option>
              </select>
            </div>
          </div>

          <div class="space-y-1">
            <label class="text-sm font-medium text-zinc-900 block">Branch Assignment</label>
            <select
              v-model="userBranchId"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
            >
              <option value="">No Branch Assigned</option>
              <option v-for="branch in branches" :key="branch.id" :value="branch.id">
                {{ branch.name }}
              </option>
            </select>
          </div>
        </form>
        <template #footer>
          <Button variant="outline" @click="isFormOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleSave" :loading="isCreating || isUpdating">Save</Button>
        </template>
      </Dialog>

      <!-- Password Reset Dialog -->
      <Dialog :isOpen="isResetOpen" title="Reset Password" @close="isResetOpen = false" size="sm">
        <div class="space-y-4">
          <p class="text-sm text-zinc-500">Enter a new password for this user. The password must contain at least 6 characters.</p>
          <Input
            label="New Password"
            type="password"
            v-model="resetPasswordVal"
            required
            placeholder="••••••••"
            :error="resetError"
          />
        </div>
        <template #footer>
          <Button variant="outline" @click="isResetOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleResetPassword" :loading="isResettingPass">Reset</Button>
        </template>
      </Dialog>
    </div>
  </AdminLayout>
</template>
