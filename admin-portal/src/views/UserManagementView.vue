<script setup lang="ts">
import { ref } from 'vue'
import { useUsers } from '@/composables/useUsers'
import { useToastStore } from '@/stores/toast'
import AdminLayout from '@/layouts/AdminLayout.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import FilterBar from '@/components/ui/FilterBar.vue'
import SearchInput from '@/components/ui/SearchInput.vue'
import DataTable from '@/components/ui/DataTable.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import AppPagination from '@/components/ui/AppPagination.vue'
import Dialog from '@/components/ui/Dialog.vue'
import Input from '@/components/ui/Input.vue'
import Button from '@/components/ui/Button.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import SectionTitle from '@/components/ui/SectionTitle.vue'
import type { components } from '@/api/generated'
import { Edit2, Trash2, Plus, Key, ShieldCheck, ShieldAlert } from 'lucide-vue-next'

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

const toast = useToastStore()

// Dialog states
const isFormOpen = ref(false)
const dialogTitle = ref('Add User')
const editingUserId = ref<string | null>(null)

// Confirm dialog states
const isDeleteConfirmOpen = ref(false)
const userIdToDelete = ref<string | null>(null)
const isDeleting = ref(false)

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

const breadcrumbs = [
  { label: 'Core Settings', to: { name: 'Dashboard' } },
  { label: 'User Accounts' }
]

const columns = [
  { key: 'name', label: 'Full Name', sortable: true },
  { key: 'email', label: 'Email Address', sortable: true },
  { key: 'phone', label: 'Phone Number' },
  { key: 'role', label: 'Role' },
  { key: 'branch_id', label: 'Branch' },
  { key: 'status', label: 'Status', align: 'center' as const },
  { key: 'actions', label: 'Actions', align: 'right' as const }
]

const openAddModal = () => {
  editingUserId.value = null
  dialogTitle.value = 'Add User Account'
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
  dialogTitle.value = 'Edit User Account'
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
      toast.success('User details updated successfully!')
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
      toast.success('User account created successfully!')
    }
    isFormOpen.value = false
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      const apiErrors = err.response.data.errors
      Object.keys(apiErrors).forEach((key) => {
        formErrors.value[key] = apiErrors[key][0]
      })
      toast.error('Validation failed. Please check input fields.')
    } else {
      toast.error(err.response?.data?.message || 'Failed to save user account')
    }
  }
}

const promptDelete = (id: string) => {
  userIdToDelete.value = id
  isDeleteConfirmOpen.value = true
}

const handleConfirmDelete = async () => {
  if (!userIdToDelete.value) return
  isDeleting.value = true
  try {
    await deleteUser(userIdToDelete.value)
    toast.success('User account deleted successfully!')
    isDeleteConfirmOpen.value = false
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to delete user account')
  } finally {
    isDeleting.value = false
    userIdToDelete.value = null
  }
}

const handleToggleStatus = async (user: User) => {
  try {
    if (user.status === 'active') {
      await deactivateUser(user.id!)
      toast.success('User account deactivated successfully.')
    } else {
      await activateUser(user.id!)
      toast.success('User account activated successfully.')
    }
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to update user status.')
  }
}

const handleResetPassword = async () => {
  if (!resetPasswordVal.value || resetPasswordVal.value.length < 6) {
    resetError.value = 'Password must contain at least 6 characters.'
    return
  }

  isResettingPass.value = true
  try {
    await resetUserPassword({ id: resetUserId.value!, password: resetPasswordVal.value })
    toast.success('User password reset successfully!')
    isResetOpen.value = false
  } catch (err: any) {
    resetError.value = err.response?.data?.message || 'Failed to reset password.'
    toast.error('Failed to reset user password.')
  } finally {
    isResettingPass.value = false
  }
}
</script>

<template>
  <AdminLayout>
    <div class="space-y-4">
      <PageHeader
        title="Users"
        subtitle="Manage administrative profiles, coaches, managers, and member accounts."
        :breadcrumbs="breadcrumbs"
      >
        <template #actions>
          <Button @click="openAddModal" class="h-9">
            <Plus class="h-4 w-4 mr-2" /> Add User
          </Button>
        </template>
      </PageHeader>

      <!-- Filter bar inputs -->
      <FilterBar :hasActiveFilters="!!search || !!role || !!branchId" @clear="search = ''; role = undefined; branchId = undefined">
        <SearchInput v-model="search" placeholder="Search by name, email or phone..." />
        
        <select
          v-model="role"
          class="h-9 rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
        >
          <option :value="undefined">All Roles</option>
          <option value="super_admin">Super Admin</option>
          <option value="manager">Manager</option>
          <option value="coach">Coach</option>
          <option value="member">Member</option>
        </select>

        <select
          v-model="branchId"
          class="h-9 rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
        >
          <option :value="undefined">All Branches</option>
          <option v-for="branch in branches" :key="branch.id" :value="branch.id">
            {{ branch.name }}
          </option>
        </select>
      </FilterBar>

      <!-- Premium DataTable -->
      <DataTable
        :columns="columns"
        :items="users"
        :isLoading="isLoading"
        :searchQuery="search"
        emptyTitle="No Users Found"
        emptyDescription="We couldn't find any users matching your query parameters."
      >
        <!-- Custom role cell -->
        <template #cell(role)="{ value }">
          <span class="capitalize text-xs font-semibold text-zinc-650">{{ value?.replace('_', ' ') }}</span>
        </template>

        <!-- Custom branch cell -->
        <template #cell(branch_id)="{ value }">
          <span class="text-xs font-semibold text-zinc-550">{{ branches.find(b => b.id === value)?.name || 'Central / All' }}</span>
        </template>

        <!-- Custom status badge cell -->
        <template #cell(status)="{ value }">
          <StatusBadge :status="value" />
        </template>

        <!-- Custom action slots -->
        <template #cell(actions)="{ item }">
          <div class="flex items-center justify-end space-x-1.5" @click.stop>
            <button
              @click="handleToggleStatus(item)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
              :title="item.status === 'active' ? 'Deactivate Account' : 'Activate Account'"
            >
              <ShieldAlert v-if="item.status === 'active'" class="h-4 w-4 text-amber-500" />
              <ShieldCheck v-else class="h-4 w-4 text-emerald-500" />
            </button>
            <button
              @click="openResetModal(item)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
              title="Reset Password"
            >
              <Key class="h-4 w-4" />
            </button>
            <button
              @click="openEditModal(item)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
              title="Edit Account Details"
            >
              <Edit2 class="h-4 w-4" />
            </button>
            <button
              @click="promptDelete(item.id!)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
              title="Delete Account"
            >
              <Trash2 class="h-4 w-4" />
            </button>
          </div>
        </template>
      </DataTable>

      <!-- Pagination -->
      <AppPagination
        v-model:page="page"
        :lastPage="meta?.last_page || 1"
        :total="meta?.total || 0"
      />

      <!-- Add / Edit Dialog -->
      <Dialog :isOpen="isFormOpen" :title="dialogTitle" @close="isFormOpen = false" size="md">
        <form @submit.prevent="handleSave" class="space-y-4">
          <SectionTitle title="Account Identity" description="Basic identification info, login password and role status." />

          <Input
            label="Full Name"
            v-model="name"
            required
            placeholder="e.g. John Doe"
            :error="formErrors.name"
          />

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
              v-else
              label="Change Password (Optional)"
              type="password"
              v-model="password"
              placeholder="Leave blank to keep same"
              :error="formErrors.password"
            />
          </div>

          <Input
            label="Phone Number"
            v-model="phone"
            required
            placeholder="e.g. 0901234567"
            :error="formErrors.phone"
          />

          <SectionTitle title="Roles & Assignments" description="Configure authorization clearance and branch isolation bounds." />

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1">
              <label class="text-sm font-semibold text-zinc-900 block">System Role</label>
              <select
                v-model="userRole"
                class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
              >
                <option value="super_admin">Super Admin</option>
                <option value="manager">Manager</option>
                <option value="coach">Coach</option>
                <option value="member">Member</option>
              </select>
            </div>

            <div class="space-y-1">
              <label class="text-sm font-semibold text-zinc-900 block">Status</label>
              <select
                v-model="userStatus"
                class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
              >
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="suspended">Suspended</option>
              </select>
            </div>
          </div>

          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Branch Assignment</label>
            <select
              v-model="userBranchId"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option value="">No Branch Assigned (Central)</option>
              <option v-for="branch in branches" :key="branch.id" :value="branch.id">
                {{ branch.name }}
              </option>
            </select>
          </div>
        </form>
        <template #footer>
          <Button variant="outline" @click="isFormOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleSave" :loading="isCreating || isUpdating">Save User Account</Button>
        </template>
      </Dialog>

      <!-- Password Reset Dialog -->
      <Dialog :isOpen="isResetOpen" title="Reset Password" @close="isResetOpen = false" size="sm">
        <div class="space-y-4">
          <p class="text-xs text-zinc-500 font-sans leading-relaxed">Enter a new secure password for this account. Passwords must contain at least 6 characters.</p>
          <Input
            label="New Secure Password"
            type="password"
            v-model="resetPasswordVal"
            required
            placeholder="••••••••"
            :error="resetError"
          />
        </div>
        <template #footer>
          <Button variant="outline" @click="isResetOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleResetPassword" :loading="isResettingPass">Reset Password</Button>
        </template>
      </Dialog>

      <!-- Confirmation Delete -->
      <ConfirmDialog
        :isOpen="isDeleteConfirmOpen"
        title="Delete User Account"
        message="Are you sure you want to permanently delete this user account? This action is irreversible."
        confirmText="Delete Account"
        variant="destructive"
        :loading="isDeleting"
        @confirm="handleConfirmDelete"
        @close="isDeleteConfirmOpen = false"
      />
    </div>
  </AdminLayout>
</template>
