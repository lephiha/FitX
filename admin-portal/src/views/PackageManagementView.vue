<script setup lang="ts">
import { ref } from 'vue'
import { usePackages } from '@/composables/usePackages'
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
import type { Package } from '@/services/package.service'
import { Edit2, Trash2, Plus } from 'lucide-vue-next'

const {
  packages,
  meta,
  branches,
  isLoading,
  search,
  status,
  branchId,
  page,
  createPackage,
  isCreating,
  updatePackage,
  isUpdating,
  deletePackage,
} = usePackages()

const toast = useToastStore()

// Dialog states
const isFormOpen = ref(false)
const dialogTitle = ref('Add Membership Plan')
const editingPackageId = ref<string | null>(null)

// Confirm dialog states
const isDeleteConfirmOpen = ref(false)
const packageIdToDelete = ref<string | null>(null)
const isDeleting = ref(false)

// Form fields
const name = ref('')
const description = ref('')
const durationMonths = ref(1)
const sessionsCount = ref(0)
const price = ref('0.00')
const packageStatus = ref<'active' | 'inactive'>('active')
const packageBranchId = ref('')
const formErrors = ref<Record<string, string>>({})

const breadcrumbs = [
  { label: 'Gym Settings', to: { name: 'Dashboard' } },
  { label: 'Plans & Packages' }
]

const columns = [
  { key: 'name', label: 'Plan Name', sortable: true },
  { key: 'branch_id', label: 'Branch' },
  { key: 'duration_months', label: 'Duration' },
  { key: 'sessions_count', label: 'Coached Sessions' },
  { key: 'price', label: 'Price' },
  { key: 'status', label: 'Status', align: 'center' as const },
  { key: 'actions', label: 'Actions', align: 'right' as const }
]

const openAddModal = () => {
  editingPackageId.value = null
  dialogTitle.value = 'Add Membership Plan'
  name.value = ''
  description.value = ''
  durationMonths.value = 1
  sessionsCount.value = 0
  price.value = '29.99'
  packageStatus.value = 'active'
  packageBranchId.value = branches.value[0]?.id || ''
  formErrors.value = {}
  isFormOpen.value = true
}

const openEditModal = (pkg: Package) => {
  editingPackageId.value = pkg.id || null
  dialogTitle.value = 'Edit Membership Plan'
  name.value = pkg.name || ''
  description.value = pkg.description || ''
  durationMonths.value = pkg.duration_months || 1
  sessionsCount.value = pkg.sessions_count || 0
  price.value = String(pkg.price) || '0.00'
  packageStatus.value = pkg.status || 'active'
  packageBranchId.value = pkg.branch_id || ''
  formErrors.value = {}
  isFormOpen.value = true
}

const handleSave = async () => {
  formErrors.value = {}

  const payload = {
    branch_id: packageBranchId.value,
    name: name.value,
    description: description.value || null,
    duration_months: Number(durationMonths.value),
    sessions_count: Number(sessionsCount.value),
    price: Number(price.value),
    status: packageStatus.value,
  }

  try {
    if (editingPackageId.value) {
      await updatePackage({ id: editingPackageId.value, payload })
      toast.success('Membership plan updated successfully!')
    } else {
      await createPackage(payload)
      toast.success('Membership plan created successfully!')
    }
    isFormOpen.value = false
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      const apiErrors = err.response.data.errors
      Object.keys(apiErrors).forEach((key) => {
        formErrors.value[key] = apiErrors[key][0]
      })
      toast.error('Validation failed. Please review form fields.')
    } else {
      toast.error(err.response?.data?.message || 'Failed to save membership plan')
    }
  }
}

const promptDelete = (id: string) => {
  packageIdToDelete.value = id
  isDeleteConfirmOpen.value = true
}

const handleConfirmDelete = async () => {
  if (!packageIdToDelete.value) return
  isDeleting.value = true
  try {
    await deletePackage(packageIdToDelete.value)
    toast.success('Membership plan deleted successfully!')
    isDeleteConfirmOpen.value = false
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to delete membership plan')
  } finally {
    isDeleting.value = false
    packageIdToDelete.value = null
  }
}
</script>

<template>
  <AdminLayout>
    <div class="space-y-4">
      <PageHeader
        title="Plans"
        subtitle="Manage membership plans, pricing, durations, and session counts."
        :breadcrumbs="breadcrumbs"
      >
        <template #actions>
          <Button @click="openAddModal" class="h-9">
            <Plus class="h-4 w-4 mr-2" /> Add Plan
          </Button>
        </template>
      </PageHeader>

      <!-- Filter bar and search -->
      <FilterBar :hasActiveFilters="!!search || !!status || !!branchId" @clear="search = ''; status = undefined; branchId = undefined">
        <SearchInput v-model="search" placeholder="Search membership plans..." />
        
        <select
          v-model="status"
          class="h-9 rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
        >
          <option :value="undefined">All Statuses</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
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
        :items="packages"
        :isLoading="isLoading"
        :searchQuery="search"
        emptyTitle="No Membership Plans Found"
        emptyDescription="We couldn't find any plans matching your search parameters."
      >
        <!-- Custom name cell with description -->
        <template #cell(name)="{ item }">
          <div class="font-semibold text-zinc-900">{{ item.name }}</div>
          <div class="text-xs text-zinc-450 truncate max-w-[250px] font-sans mt-0.5" :title="item.description">
            {{ item.description || 'No description provided' }}
          </div>
        </template>

        <!-- Custom branch cell -->
        <template #cell(branch_id)="{ value }">
          <span class="text-xs font-semibold text-zinc-550">{{ branches.find(b => b.id === value)?.name || '-' }}</span>
        </template>

        <!-- Custom duration cell -->
        <template #cell(duration_months)="{ value }">
          <span class="text-xs font-semibold text-zinc-650">{{ value }} Month{{ value > 1 ? 's' : '' }}</span>
        </template>

        <!-- Custom session count cell -->
        <template #cell(sessions_count)="{ value }">
          <span v-if="value === 0" class="text-zinc-400 text-xs italic font-medium">Unlimited Sessions</span>
          <span v-else class="text-xs font-semibold text-zinc-650">{{ value }} Sessions</span>
        </template>

        <!-- Custom price cell -->
        <template #cell(price)="{ value }">
          <span class="font-bold text-zinc-900">${{ Number(value).toFixed(2) }}</span>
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
              title="Edit Plan"
            >
              <Edit2 class="h-4 w-4" />
            </button>
            <button
              @click="promptDelete(item.id!)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
              title="Delete Plan"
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
        <form @submit.prevent="handleSave" class="space-y-4 font-sans">
          <SectionTitle title="Identity & Details" description="Configure basic plan identification parameters and specifications." />

          <Input
            label="Plan Name"
            v-model="name"
            required
            placeholder="e.g. VIP Yearly Package"
            :error="formErrors.name"
          />

          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Description (Optional)</label>
            <textarea
              v-model="description"
              placeholder="e.g. Includes locker, towels, and pool access..."
              rows="2.5"
              class="flex w-full rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 focus:ring-1"
            ></textarea>
          </div>

          <SectionTitle title="pricing & conditions" description="Duration terms, session boundaries, pricing, and branch isolation rules." />

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Input
              label="Duration (Months)"
              type="number"
              v-model="durationMonths"
              required
              min="1"
              :error="formErrors.duration_months"
            />

            <Input
              label="Coach Sessions Count (0 for Unlimited)"
              type="number"
              v-model="sessionsCount"
              required
              min="0"
              :error="formErrors.sessions_count"
            />
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Input
              label="Price ($ USD)"
              type="number"
              step="0.01"
              v-model="price"
              required
              min="0"
              :error="formErrors.price"
            />

            <div class="space-y-1">
              <label class="text-sm font-semibold text-zinc-900 block">Status</label>
              <select
                v-model="packageStatus"
                class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
              >
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
          </div>

          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Branch Assignment</label>
            <select
              v-model="packageBranchId"
              required
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option v-for="branch in branches" :key="branch.id" :value="branch.id">
                {{ branch.name }}
              </option>
            </select>
          </div>
        </form>
        <template #footer>
          <Button variant="outline" @click="isFormOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleSave" :loading="isCreating || isUpdating">Save Plan</Button>
        </template>
      </Dialog>

      <!-- Confirmation Delete -->
      <ConfirmDialog
        :isOpen="isDeleteConfirmOpen"
        title="Delete Membership Plan"
        message="Are you sure you want to delete this membership plan? New membership contracts cannot be sold under this plan once deleted."
        confirmText="Delete Plan"
        variant="destructive"
        :loading="isDeleting"
        @confirm="handleConfirmDelete"
        @close="isDeleteConfirmOpen = false"
      />
    </div>
  </AdminLayout>
</template>
