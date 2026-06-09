<script setup lang="ts">
import { ref } from 'vue'
import { useCoaches } from '@/composables/useCoaches'
import AdminLayout from '@/layouts/AdminLayout.vue'
import Input from '@/components/ui/Input.vue'
import Button from '@/components/ui/Button.vue'
import Dialog from '@/components/ui/Dialog.vue'
import type { components } from '@/api/generated'
import { Edit2, Trash2, Plus, Search, CheckCircle2, XCircle } from 'lucide-vue-next'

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

// Dialog states
const isFormOpen = ref(false)
const dialogTitle = ref('Add Coach Profile')
const editingCoachId = ref<string | null>(null)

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

  // Parse comma-separated inputs into arrays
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
    }
    isFormOpen.value = false
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      const apiErrors = err.response.data.errors
      Object.keys(apiErrors).forEach((key) => {
        formErrors.value[key] = apiErrors[key][0]
      })
    } else {
      alert(err.response?.data?.message || 'Failed to save coach profile')
    }
  }
}

const handleDelete = async (id: string) => {
  if (confirm('Are you sure you want to delete this coach profile?')) {
    try {
      await deleteCoach(id)
    } catch (err: any) {
      alert(err.response?.data?.message || 'Failed to delete coach profile')
    }
  }
}

const handleToggleStatus = async (coach: Coach) => {
  try {
    if (coach.status === 'active') {
      await deactivateCoach(coach.id!)
    } else {
      await activateCoach(coach.id!)
    }
  } catch (err: any) {
    alert(err.response?.data?.message || 'Failed to update coach status')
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
              placeholder="Search coaches..."
              class="pl-9 pr-4 py-1.5 h-9 w-full rounded-md border border-zinc-200 bg-white text-sm focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
            />
          </div>
          <!-- Specialty filter -->
          <input
            v-model="specialty"
            type="text"
            placeholder="e.g. Yoga"
            class="px-3 py-1.5 h-9 w-40 rounded-md border border-zinc-200 bg-white text-sm focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
          />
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
          <Plus class="h-4 w-4 mr-2" /> Add Coach
        </Button>
      </div>

      <!-- Table -->
      <div class="bg-white border border-zinc-200 rounded-md overflow-hidden shadow-xs">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-zinc-50 border-b border-zinc-200 text-zinc-500 font-medium text-xs uppercase tracking-wider">
              <th class="px-6 py-3">Code</th>
              <th class="px-6 py-3">Name</th>
              <th class="px-6 py-3">Specialties</th>
              <th class="px-6 py-3">Exp</th>
              <th class="px-6 py-3">Rating</th>
              <th class="px-6 py-3">Status</th>
              <th class="px-6 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-zinc-200 text-sm text-zinc-900">
            <tr v-if="isLoading">
              <td colspan="7" class="px-6 py-12 text-center text-zinc-400">
                Loading coaches...
              </td>
            </tr>
            <tr v-else-if="coaches.length === 0">
              <td colspan="7" class="px-6 py-12 text-center text-zinc-400">
                No coaches found.
              </td>
            </tr>
            <tr v-for="coach in coaches" :key="coach.id" class="hover:bg-zinc-50">
              <td class="px-6 py-4 font-mono text-xs">{{ coach.employee_code }}</td>
              <td class="px-6 py-4 font-medium">
                {{ coach.user?.name || 'Unnamed Coach' }}
                <div class="text-xs text-zinc-400">{{ coach.user?.email }}</div>
              </td>
              <td class="px-6 py-4">
                <div class="flex flex-wrap gap-1">
                  <span
                    v-for="s in coach.specialties"
                    :key="s"
                    class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs bg-zinc-100 text-zinc-700 border border-zinc-200"
                  >
                    {{ s }}
                  </span>
                </div>
              </td>
              <td class="px-6 py-4 text-zinc-600">{{ coach.experience_years ? `${coach.experience_years} yrs` : '-' }}</td>
              <td class="px-6 py-4 font-semibold text-zinc-900">{{ coach.rating ? `${coach.rating.toFixed(2)} ★` : '-' }}</td>
              <td class="px-6 py-4">
                <span
                  class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border"
                  :class="{
                    'bg-green-50 text-green-700 border-green-200': coach.status === 'active',
                    'bg-red-50 text-red-700 border-red-200': coach.status === 'inactive',
                  }"
                >
                  {{ coach.status }}
                </span>
              </td>
              <td class="px-6 py-4 text-right space-x-2">
                <button
                  @click="handleToggleStatus(coach)"
                  class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
                  :title="coach.status === 'active' ? 'Deactivate' : 'Activate'"
                >
                  <XCircle v-if="coach.status === 'active'" class="h-4 w-4 text-amber-500" />
                  <CheckCircle2 v-else class="h-4 w-4 text-green-500" />
                </button>
                <button
                  @click="openEditModal(coach)"
                  class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
                  title="Edit Profile"
                >
                  <Edit2 class="h-4 w-4" />
                </button>
                <button
                  @click="handleDelete(coach.id!)"
                  class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-red-600 hover:bg-red-50 transition-colors cursor-pointer"
                  title="Delete Profile"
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

      <!-- Dialog Form -->
      <Dialog :isOpen="isFormOpen" :title="dialogTitle" @close="isFormOpen = false" size="lg">
        <form @submit.prevent="handleSave" class="space-y-4">
          <div class="grid grid-cols-2 gap-4">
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

          <div class="grid grid-cols-2 gap-4">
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
              label="Phone Number"
              v-model="phone"
              required
              placeholder="e.g. 0906666888"
              :error="formErrors.phone"
            />
          </div>

          <div class="grid grid-cols-3 gap-4">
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

          <div class="grid grid-cols-2 gap-4">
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

            <div class="space-y-1">
              <label class="text-sm font-medium text-zinc-900 block">Status</label>
              <select
                v-model="coachStatus"
                class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
              >
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
          </div>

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

          <div class="space-y-1">
            <label class="text-sm font-medium text-zinc-900 block">Biography</label>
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
          <Button @click="handleSave" :loading="isCreating || isUpdating">Save</Button>
        </template>
      </Dialog>
    </div>
  </AdminLayout>
</template>
