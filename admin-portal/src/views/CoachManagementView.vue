<script setup lang="ts">
import { ref } from 'vue'
import { useCoaches } from '@/composables/useCoaches'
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
import { Edit2, Trash2, Plus, CheckCircle2, XCircle } from 'lucide-vue-next'

type Coach = components['schemas']['Coach']

const {
  coaches,
  meta,
  branches,
  isLoading,
  search,
  specialty,
  branchId,
  page,
  createCoach,
  isCreating,
  updateCoach,
  isUpdating,
  deleteCoach,
  activateCoach,
  deactivateCoach,
} = useCoaches()

const toast = useToastStore()

// Dialog states
const isFormOpen = ref(false)
const dialogTitle = ref('Add Coach Profile')
const editingCoachId = ref<string | null>(null)

// Confirm dialog states
const isDeleteConfirmOpen = ref(false)
const coachIdToDelete = ref<string | null>(null)
const isDeleting = ref(false)

// Form fields
const email = ref('')
const password = ref('')
const name = ref('')
const phone = ref('')
const userBranchId = ref('')
const employeeCode = ref('')
const specialtiesText = ref('')
const experienceYears = ref<number | ''>('')
const certificationsText = ref('')
const bio = ref('')
const rating = ref<number | ''>('')
const coachStatus = ref<'active' | 'inactive'>('active')
const formErrors = ref<Record<string, string>>({})

const breadcrumbs = [
  { label: 'Gym Settings', to: { name: 'Dashboard' } },
  { label: 'Coaches' }
]

const columns = [
  { key: 'employee_code', label: 'Emp Code', sortable: true },
  { key: 'name', label: 'Coach Info', sortable: true },
  { key: 'specialties', label: 'Specialties' },
  { key: 'experience_years', label: 'Experience' },
  { key: 'rating', label: 'Rating' },
  { key: 'status', label: 'Status', align: 'center' as const },
  { key: 'actions', label: 'Actions', align: 'right' as const }
]

const openAddModal = () => {
  editingCoachId.value = null
  dialogTitle.value = 'Add Coach Profile'
  email.value = ''
  password.value = ''
  name.value = ''
  phone.value = ''
  userBranchId.value = ''
  employeeCode.value = ''
  specialtiesText.value = ''
  experienceYears.value = ''
  certificationsText.value = ''
  bio.value = ''
  rating.value = ''
  coachStatus.value = 'active'
  formErrors.value = {}
  isFormOpen.value = true
}

const openEditModal = (coach: Coach) => {
  editingCoachId.value = coach.id || null
  dialogTitle.value = 'Edit Coach Profile'
  email.value = coach.user?.email || ''
  password.value = ''
  name.value = coach.user?.name || ''
  phone.value = coach.user?.phone || ''
  userBranchId.value = coach.user?.branch_id || ''
  employeeCode.value = coach.employee_code || ''
  specialtiesText.value = coach.specialties?.join(', ') || ''
  experienceYears.value = coach.experience_years ?? ''
  certificationsText.value = coach.certifications?.join(', ') || ''
  bio.value = coach.bio || ''
  rating.value = coach.rating ?? ''
  coachStatus.value = (coach.status as any) || 'active'
  formErrors.value = {}
  isFormOpen.value = true
}

const handleSave = async () => {
  formErrors.value = {}

  const specialties = specialtiesText.value
    ? specialtiesText.value.split(',').map((s) => s.trim()).filter(Boolean)
    : []
  const certifications = certificationsText.value
    ? certificationsText.value.split(',').map((c) => c.trim()).filter(Boolean)
    : []

  try {
    if (editingCoachId.value) {
      const payload = {
        email: email.value,
        password: password.value || null,
        name: name.value,
        phone: phone.value,
        branch_id: userBranchId.value || null,
        employee_code: employeeCode.value,
        specialties,
        experience_years: experienceYears.value === '' ? undefined : Number(experienceYears.value),
        certifications,
        bio: bio.value || undefined,
        rating: rating.value === '' ? undefined : Number(rating.value),
        status: coachStatus.value,
      }
      await updateCoach({ id: editingCoachId.value, payload })
      toast.success('Coach profile updated successfully!')
    } else {
      const payload = {
        email: email.value,
        password: password.value,
        name: name.value,
        phone: phone.value,
        branch_id: userBranchId.value || null,
        employee_code: employeeCode.value,
        specialties,
        experience_years: experienceYears.value === '' ? undefined : Number(experienceYears.value),
        certifications,
        bio: bio.value || undefined,
        rating: rating.value === '' ? undefined : Number(rating.value),
        status: coachStatus.value,
      }
      await createCoach(payload)
      toast.success('Coach profile created successfully!')
    }
    isFormOpen.value = false
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      const apiErrors = err.response.data.errors
      Object.keys(apiErrors).forEach((key) => {
        formErrors.value[key] = apiErrors[key][0]
      })
      toast.error('Validation failed. Please double check the fields.')
    } else {
      toast.error(err.response?.data?.message || 'Failed to save coach profile')
    }
  }
}

const promptDelete = (id: string) => {
  coachIdToDelete.value = id
  isDeleteConfirmOpen.value = true
}

const handleConfirmDelete = async () => {
  if (!coachIdToDelete.value) return
  isDeleting.value = true
  try {
    await deleteCoach(coachIdToDelete.value)
    toast.success('Coach profile soft-deleted successfully!')
    isDeleteConfirmOpen.value = false
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to delete coach profile')
  } finally {
    isDeleting.value = false
    coachIdToDelete.value = null
  }
}

const handleToggleStatus = async (coach: Coach) => {
  try {
    if (coach.status === 'active') {
      await deactivateCoach(coach.id!)
      toast.success('Coach deactivated successfully.')
    } else {
      await activateCoach(coach.id!)
      toast.success('Coach activated successfully.')
    }
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to update coach status')
  }
}
</script>

<template>
  <AdminLayout>
    <div class="space-y-4">
      <PageHeader
        title="Coaches"
        subtitle="Manage personal trainers, profiles, specialties, and ratings."
        :breadcrumbs="breadcrumbs"
      >
        <template #actions>
          <Button @click="openAddModal" class="h-9">
            <Plus class="h-4 w-4 mr-2" /> Add Coach
          </Button>
        </template>
      </PageHeader>

      <!-- Filter bar and search -->
      <FilterBar :hasActiveFilters="!!search || !!specialty || !!branchId" @clear="search = ''; specialty = ''; branchId = undefined">
        <SearchInput v-model="search" placeholder="Search coach by code or name..." />
        
        <input
          v-model="specialty"
          type="text"
          placeholder="Filter by specialty (e.g. Yoga)..."
          class="px-3 py-1.5 h-9 w-52 rounded-md border border-zinc-200 bg-white text-sm focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 placeholder:text-zinc-400 text-zinc-700 shadow-xs"
        />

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
        :items="coaches"
        :isLoading="isLoading"
        :searchQuery="search"
        emptyTitle="No Coaches Found"
        emptyDescription="We couldn't find any coaches matching your search parameters."
      >
        <!-- Custom code cell -->
        <template #cell(employee_code)="{ value }">
          <span class="font-mono text-xs font-bold text-zinc-900 bg-zinc-50 border border-zinc-150 rounded px-1.5 py-0.5">{{ value }}</span>
        </template>

        <!-- Custom name cell -->
        <template #cell(name)="{ item }">
          <div class="font-semibold text-zinc-900">{{ item.user?.name || 'Unnamed Coach' }}</div>
          <div class="text-xs text-zinc-400 font-sans mt-0.5">{{ item.user?.email }}</div>
        </template>

        <!-- Custom specialties cell -->
        <template #cell(specialties)="{ value }">
          <div class="flex flex-wrap gap-1">
            <span
              v-for="s in value"
              :key="s"
              class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-zinc-100 text-zinc-700 border border-zinc-200/50 font-bold"
            >
              {{ s }}
            </span>
            <span v-if="!value || value.length === 0" class="text-zinc-400 text-xs italic">None</span>
          </div>
        </template>

        <!-- Custom experience cell -->
        <template #cell(experience_years)="{ value }">
          <span class="text-zinc-650 text-xs font-semibold">{{ value ? `${value} years` : 'N/A' }}</span>
        </template>

        <!-- Custom rating cell -->
        <template #cell(rating)="{ value }">
          <span class="font-bold text-zinc-900 text-xs">{{ value ? `${value.toFixed(2)} ★` : 'N/A' }}</span>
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
              :title="item.status === 'active' ? 'Deactivate Coach' : 'Activate Coach'"
            >
              <XCircle v-if="item.status === 'active'" class="h-4 w-4 text-amber-500" />
              <CheckCircle2 v-else class="h-4 w-4 text-emerald-500" />
            </button>
            <button
              @click="openEditModal(item)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
              title="Edit Profile"
            >
              <Edit2 class="h-4 w-4" />
            </button>
            <button
              @click="promptDelete(item.id!)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
              title="Delete Profile"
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

      <!-- Dialog Form -->
      <Dialog :isOpen="isFormOpen" :title="dialogTitle" @close="isFormOpen = false" size="lg">
        <form @submit.prevent="handleSave" class="space-y-4 font-sans">
          <SectionTitle title="Personal Details" description="Coach identity, login parameters, and contact coordinates." />
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Input
              label="Full Name"
              v-model="name"
              required
              placeholder="e.g. Elena Rostova"
              :error="formErrors.name"
            />
            <Input
              label="Email Address"
              type="email"
              v-model="email"
              required
              placeholder="e.g. coach@fitx.vn"
              :error="formErrors.email"
            />
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Input
              v-if="!editingCoachId"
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

            <Input
              label="Phone Number"
              v-model="phone"
              required
              placeholder="e.g. 0906666888"
              :error="formErrors.phone"
            />
          </div>

          <SectionTitle title="Employee & Professional Profile" description="Specialties, coaching certifications, assignments, and ranking metrics." />

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <Input
              label="Employee Code"
              v-model="employeeCode"
              required
              placeholder="e.g. EMP010"
              :error="formErrors.employee_code"
            />
            <Input
              label="Experience Years"
              type="number"
              v-model="experienceYears"
              placeholder="e.g. 5"
              :error="formErrors.experience_years"
            />
            <Input
              label="Rating (0 - 5)"
              type="number"
              v-model="rating"
              placeholder="e.g. 4.9"
              :error="formErrors.rating"
            />
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1">
              <label class="text-sm font-semibold text-zinc-900 block">Branch Assignment</label>
              <select
                v-model="userBranchId"
                class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
              >
                <option value="">No Branch Assigned</option>
                <option v-for="branch in branches" :key="branch.id" :value="branch.id">
                  {{ branch.name }}
                </option>
              </select>
            </div>

            <div class="space-y-1">
              <label class="text-sm font-semibold text-zinc-900 block">Status</label>
              <select
                v-model="coachStatus"
                class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
              >
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Input
              label="Specialties (comma separated)"
              v-model="specialtiesText"
              placeholder="e.g. Yoga, Pilates, Stretching"
              :error="formErrors.specialties"
            />

            <Input
              label="Certifications (comma separated)"
              v-model="certificationsText"
              placeholder="e.g. RYT 200, IFBB Pro Card"
              :error="formErrors.certifications"
            />
          </div>

          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Biography</label>
            <textarea
              v-model="bio"
              rows="3"
              placeholder="Tell us about the coach..."
              class="flex w-full rounded-md border border-zinc-200 bg-transparent px-3 py-2 text-sm shadow-xs transition-colors placeholder:text-zinc-400 focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
            />
          </div>
        </form>
        <template #footer>
          <Button variant="outline" @click="isFormOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleSave" :loading="isCreating || isUpdating">Save Coach Profile</Button>
        </template>
      </Dialog>

      <!-- Confirmation Delete Dialog -->
      <ConfirmDialog
        :isOpen="isDeleteConfirmOpen"
        title="Delete Coach Profile"
        message="Are you sure you want to permanently delete this coach profile? This action will disable their trainer association."
        confirmText="Delete Profile"
        variant="destructive"
        :loading="isDeleting"
        @confirm="handleConfirmDelete"
        @close="isDeleteConfirmOpen = false"
      />
    </div>
  </AdminLayout>
</template>
