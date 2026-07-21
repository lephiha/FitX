<script setup lang="ts">
import { ref } from 'vue'
import { useBranches } from '@/composables/useBranches'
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
import { Edit2, Trash2, Plus } from 'lucide-vue-next'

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

const toast = useToastStore()

// Dialog states
const isFormOpen = ref(false)
const dialogTitle = ref('Add Branch')
const editingBranchId = ref<string | null>(null)

// Confirm dialog states
const isDeleteConfirmOpen = ref(false)
const branchIdToDelete = ref<string | null>(null)
const isDeleting = ref(false)

// Form fields
const code = ref('')
const name = ref('')
const phone = ref('')
const email = ref('')
const address = ref('')
const branchStatus = ref<'active' | 'inactive' | 'suspended'>('active')
const formErrors = ref<Record<string, string>>({})

const breadcrumbs = [
  { label: 'Overview', to: { name: 'Dashboard' } },
  { label: 'Branches' }
]

const columns = [
  { key: 'code', label: 'Code', sortable: true },
  { key: 'name', label: 'Name', sortable: true },
  { key: 'phone', label: 'Phone' },
  { key: 'email', label: 'Email' },
  { key: 'address', label: 'Address' },
  { key: 'status', label: 'Status', align: 'center' as const },
  { key: 'actions', label: 'Actions', align: 'right' as const }
]

const openAddModal = () => {
  editingBranchId.value = null
  dialogTitle.value = 'Add New Branch'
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
      toast.success('Branch updated successfully!')
    } else {
      await createBranch(payload)
      toast.success('Branch created successfully!')
    }
    isFormOpen.value = false
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      const apiErrors = err.response.data.errors
      Object.keys(apiErrors).forEach((key) => {
        formErrors.value[key] = apiErrors[key][0]
      })
      toast.error('Validation failed. Please verify the form inputs.')
    } else {
      toast.error(err.response?.data?.message || 'Failed to save branch')
    }
  }
}

const promptDelete = (id: string) => {
  branchIdToDelete.value = id
  isDeleteConfirmOpen.value = true
}

const handleConfirmDelete = async () => {
  if (!branchIdToDelete.value) return
  isDeleting.value = true
  try {
    await deleteBranch(branchIdToDelete.value)
    toast.success('Branch soft-deleted successfully!')
    isDeleteConfirmOpen.value = false
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to delete branch')
  } finally {
    isDeleting.value = false
    branchIdToDelete.value = null
  }
}
</script>

<template>
  <AdminLayout>
    <div class="space-y-4">
      <PageHeader
        title="Branches"
        subtitle="Manage fitness branches, contacts, and operation states."
        :breadcrumbs="breadcrumbs"
      >
        <template #actions>
          <Button @click="openAddModal" class="h-9">
            <Plus class="h-4 w-4 mr-2" /> Add Branch
          </Button>
        </template>
      </PageHeader>

      <!-- Filter bar and search -->
      <FilterBar :hasActiveFilters="!!search" @clear="search = ''">
        <SearchInput v-model="search" placeholder="Search branches by code or name..." />
      </FilterBar>

      <!-- Premium DataTable -->
      <DataTable
        :columns="columns"
        :items="branches"
        :isLoading="isLoading"
        :searchQuery="search"
        emptyTitle="No Branches Found"
        emptyDescription="We couldn't find any branches matching your search query."
      >
        <!-- Custom code cell -->
        <template #cell(code)="{ value }">
          <span class="font-mono text-xs font-bold text-zinc-900 bg-zinc-50 border border-zinc-150 rounded px-1.5 py-0.5">{{ value }}</span>
        </template>

        <!-- Custom status badge cell -->
        <template #cell(status)="{ value }">
          <StatusBadge :status="value" />
        </template>

        <!-- Custom action slots -->
        <template #cell(actions)="{ item }">
          <div class="flex items-center justify-end space-x-1.5" @click.stop>
            <button
              @click="openEditModal(item)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
              title="Edit Branch"
            >
              <Edit2 class="h-4 w-4" />
            </button>
            <button
              @click="promptDelete(item.id!)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
              title="Delete Branch"
            >
              <Trash2 class="h-4 w-4" />
            </button>
          </div>
        </template>
      </DataTable>

      <!-- Pagination metadata -->
      <AppPagination
        v-model:page="page"
        :lastPage="meta?.last_page || 1"
        :total="meta?.total || 0"
      />

      <!-- Add/Edit dialog -->
      <Dialog :isOpen="isFormOpen" :title="dialogTitle" @close="isFormOpen = false" size="md">
        <form @submit.prevent="handleSave" class="space-y-5">
          <!-- Section Information header -->
          <SectionTitle title="Branch Details" description="Fill branch identity, operational details, and contact coordinates." />

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Input
              label="Phone"
              v-model="phone"
              required
              placeholder="e.g. 0281111111"
              :error="formErrors.phone"
            />

            <Input
              label="Email Address"
              v-model="email"
              type="email"
              placeholder="e.g. branchq1@fitx.vn"
              :error="formErrors.email"
            />
          </div>

          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Address <span class="text-rose-500">*</span></label>
            <textarea
              v-model="address"
              required
              rows="3"
              placeholder="e.g. 123 Nguyễn Huệ, Quận 1, TP. HCM"
              class="flex w-full rounded-md border border-zinc-200 bg-transparent px-3 py-2 text-sm shadow-xs transition-colors placeholder:text-zinc-400 focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 disabled:cursor-not-allowed disabled:opacity-50"
              :class="{ 'border-rose-500 focus-visible:ring-rose-500': formErrors.address }"
            />
            <p v-if="formErrors.address" class="text-xs text-rose-500 font-semibold mt-1">{{ formErrors.address }}</p>
          </div>

          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Operation Status</label>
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
          <Button @click="handleSave" :loading="isCreating || isUpdating">Save Branch</Button>
        </template>
      </Dialog>

      <!-- Custom Confirmation dialog -->
      <ConfirmDialog
        :isOpen="isDeleteConfirmOpen"
        title="Confirm Soft Delete"
        message="Are you sure you want to delete this branch? The branch data will be preserved but marked inactive."
        confirmText="Delete"
        variant="destructive"
        :loading="isDeleting"
        @confirm="handleConfirmDelete"
        @close="isDeleteConfirmOpen = false"
      />
    </div>
  </AdminLayout>
</template>
