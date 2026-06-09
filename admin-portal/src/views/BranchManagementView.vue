<script setup lang="ts">
import { ref } from 'vue'
import { useBranches } from '@/composables/useBranches'
import AdminLayout from '@/layouts/AdminLayout.vue'
import Input from '@/components/ui/Input.vue'
import Button from '@/components/ui/Button.vue'
import Dialog from '@/components/ui/Dialog.vue'
import type { components } from '@/api/generated'
import { Edit2, Trash2, Plus, Search } from 'lucide-vue-next'

type Branch = components['schemas']['Branch']

const {
  branches,
  meta,
  isLoading,
  search,
  page,
  createBranch,
  isCreating,
  updateBranch,
  isUpdating,
  deleteBranch,
} = useBranches()

// Dialog states
const isFormOpen = ref(false)
const dialogTitle = ref('Add Branch')
const editingBranchId = ref<string | null>(null)

// Form fields
const code = ref('')
const name = ref('')
const phone = ref('')
const email = ref('')
const address = ref('')
const branchStatus = ref<'active' | 'inactive' | 'suspended'>('active')
const formErrors = ref<Record<string, string>>({})

const openAddModal = () => {
  editingBranchId.value = null
  dialogTitle.value = 'Add Branch'
  code.value = ''
  name.value = ''
  phone.value = ''
  email.value = ''
  address.value = ''
  branchStatus.value = 'active'
  formErrors.value = {}
  isFormOpen.value = true
}

const openEditModal = (branch: Branch) => {
  editingBranchId.value = branch.id || null
  dialogTitle.value = 'Edit Branch'
  code.value = branch.code || ''
  name.value = branch.name || ''
  phone.value = branch.phone || ''
  email.value = branch.email || ''
  address.value = branch.address || ''
  branchStatus.value = (branch.status as any) || 'active'
  formErrors.value = {}
  isFormOpen.value = true
}

const handleSave = async () => {
  formErrors.value = {}
  
  const payload = {
    code: code.value,
    name: name.value,
    phone: phone.value,
    email: email.value || null,
    address: address.value,
    status: branchStatus.value,
  }

  try {
    if (editingBranchId.value) {
      await updateBranch({ id: editingBranchId.value, payload })
    } else {
      await createBranch(payload)
    }
    isFormOpen.value = false
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      const apiErrors = err.response.data.errors
      Object.keys(apiErrors).forEach((key) => {
        formErrors.value[key] = apiErrors[key][0]
      })
    } else {
      alert(err.response?.data?.message || 'Failed to save branch')
    }
  }
}

const handleDelete = async (id: string) => {
  if (confirm('Are you sure you want to delete this branch?')) {
    try {
      await deleteBranch(id)
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to delete branch')
    }
  }
}
</script>

<template>
  <AdminLayout>
    <div class="space-y-4">
      <!-- Toolbar -->
      <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="relative w-72">
          <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-zinc-400">
            <Search class="h-4 w-4" />
          </span>
          <input
            v-model="search"
            type="text"
            placeholder="Search branches..."
            class="pl-9 pr-4 py-1.5 h-9 w-full rounded-md border border-zinc-200 bg-white text-sm focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
          />
        </div>
        <Button @click="openAddModal" class="h-9">
          <Plus class="h-4 w-4 mr-2" /> Add Branch
        </Button>
      </div>

      <!-- Table -->
      <div class="bg-white border border-zinc-200 rounded-md overflow-hidden shadow-xs">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-zinc-50 border-b border-zinc-200 text-zinc-500 font-medium text-xs uppercase tracking-wider">
              <th class="px-6 py-3">Code</th>
              <th class="px-6 py-3">Name</th>
              <th class="px-6 py-3">Phone</th>
              <th class="px-6 py-3">Email</th>
              <th class="px-6 py-3">Address</th>
              <th class="px-6 py-3">Status</th>
              <th class="px-6 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-zinc-200 text-sm text-zinc-900">
            <tr v-if="isLoading">
              <td colspan="7" class="px-6 py-12 text-center text-zinc-400">
                Loading branches...
              </td>
            </tr>
            <tr v-else-if="branches.length === 0">
              <td colspan="7" class="px-6 py-12 text-center text-zinc-400">
                No branches found.
              </td>
            </tr>
            <tr v-for="branch in branches" :key="branch.id" class="hover:bg-zinc-50">
              <td class="px-6 py-4 font-mono text-xs">{{ branch.code }}</td>
              <td class="px-6 py-4 font-medium">{{ branch.name }}</td>
              <td class="px-6 py-4">{{ branch.phone }}</td>
              <td class="px-6 py-4 text-zinc-500">{{ branch.email || '-' }}</td>
              <td class="px-6 py-4 text-zinc-500 truncate max-w-[200px]">{{ branch.address }}</td>
              <td class="px-6 py-4">
                <span
                  class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border"
                  :class="{
                    'bg-green-50 text-green-700 border-green-200': branch.status === 'active',
                    'bg-red-50 text-red-700 border-red-200': branch.status === 'inactive',
                    'bg-amber-50 text-amber-700 border-amber-200': branch.status === 'suspended'
                  }"
                >
                  {{ branch.status }}
                </span>
              </td>
              <td class="px-6 py-4 text-right space-x-2">
                <button
                  @click="openEditModal(branch)"
                  class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
                >
                  <Edit2 class="h-4 w-4" />
                </button>
                <button
                  @click="handleDelete(branch.id!)"
                  class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-red-600 hover:bg-red-50 transition-colors cursor-pointer"
                >
                  <Trash2 class="h-4 w-4" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination Footer -->
      <div v-if="meta && meta.last_page! > 1" class="flex justify-between items-center text-sm text-zinc-500">
        <div>Showing page {{ page }} of {{ meta.last_page }} (Total: {{ meta.total }})</div>
        <div class="flex space-x-2">
          <Button
            size="sm"
            variant="outline"
            :disabled="page === 1"
            @click="page--"
          >
            Previous
          </Button>
          <Button
            size="sm"
            variant="outline"
            :disabled="page === meta.last_page"
            @click="page++"
          >
            Next
          </Button>
        </div>
      </div>

      <!-- Form Dialog -->
      <Dialog :isOpen="isFormOpen" :title="dialogTitle" @close="isFormOpen = false" size="md">
        <form @submit.prevent="handleSave" class="space-y-4">
          <Input
            label="Branch Code"
            v-model="code"
            required
            placeholder="e.g. BQ1"
            :error="formErrors.code"
            :disabled="!!editingBranchId"
          />

          <Input
            label="Branch Name"
            v-model="name"
            required
            placeholder="e.g. Chi nhánh Quận 1"
            :error="formErrors.name"
          />

          <Input
            label="Phone"
            v-model="phone"
            required
            placeholder="e.g. 0281111111"
            :error="formErrors.phone"
          />

          <Input
            label="Email"
            v-model="email"
            type="email"
            placeholder="e.g. branchq1@fitx.vn"
            :error="formErrors.email"
          />

          <div class="space-y-1">
            <label class="text-sm font-medium text-zinc-900 block">Address <span class="text-red-500">*</span></label>
            <textarea
              v-model="address"
              required
              rows="3"
              placeholder="e.g. District 1, HCMC"
              class="flex w-full rounded-md border border-zinc-200 bg-transparent px-3 py-2 text-sm shadow-xs transition-colors placeholder:text-zinc-400 focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 disabled:cursor-not-allowed disabled:opacity-50"
              :class="{ 'border-red-500': formErrors.address }"
            />
            <p v-if="formErrors.address" class="text-xs text-red-500 font-medium mt-1">{{ formErrors.address }}</p>
          </div>

          <div class="space-y-1">
            <label class="text-sm font-medium text-zinc-900 block">Status</label>
            <select
              v-model="branchStatus"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
            >
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
              <option value="suspended">Suspended</option>
            </select>
          </div>
        </form>
        <template #footer>
          <Button variant="outline" @click="isFormOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleSave" :loading="isCreating || isUpdating">Save</Button>
        </template>
      </Dialog>
    </div>
  </AdminLayout>
</template>
