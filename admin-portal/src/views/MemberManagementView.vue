<script setup lang="ts">
import { ref } from 'vue'
import { useMembers } from '@/composables/useMembers'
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
import type { Member } from '@/services/member.service'
import { Edit2, Trash2, Plus, UserRoundCheck } from 'lucide-vue-next'

const {
  members,
  meta,
  branches,
  coaches,
  isLoading,
  search,
  status,
  branchId,
  coachId,
  page,
  createMember,
  isCreating,
  updateMember,
  isUpdating,
  deleteMember,
  assignCoach,
} = useMembers()

const toast = useToastStore()

// Dialog states
const isFormOpen = ref(false)
const dialogTitle = ref('Add Member')
const editingMemberId = ref<string | null>(null)

// Confirm dialog states
const isDeleteConfirmOpen = ref(false)
const memberIdToDelete = ref<string | null>(null)
const isDeleting = ref(false)

// Form fields
const memberCode = ref('')
const fullName = ref('')
const phone = ref('')
const email = ref('')
const gender = ref<'male' | 'female' | 'other' | ''>('')
const dateOfBirth = ref('')
const address = ref('')
const emergencyContactName = ref('')
const emergencyContactPhone = ref('')
const notes = ref('')
const memberStatus = ref<'active' | 'inactive'>('active')
const memberBranchId = ref('')
const memberCoachId = ref('')
const formErrors = ref<Record<string, string>>({})

// Coach assignment dialog state
const isAssignOpen = ref(false)
const assignMemberId = ref<string | null>(null)
const assignCoachIdVal = ref('')
const assignError = ref('')
const isAssigningCoachVal = ref(false)

const breadcrumbs = [
  { label: 'Gym Settings', to: { name: 'Dashboard' } },
  { label: 'Members' }
]

const columns = [
  { key: 'member_code', label: 'Member Code', sortable: true },
  { key: 'full_name', label: 'Full Name', sortable: true },
  { key: 'phone', label: 'Phone' },
  { key: 'branch_id', label: 'Branch' },
  { key: 'assigned_coach_id', label: 'Assigned Coach' },
  { key: 'status', label: 'Status', align: 'center' as const },
  { key: 'actions', label: 'Actions', align: 'right' as const }
]

const openAddModal = () => {
  editingMemberId.value = null
  dialogTitle.value = 'Add Member Profile'
  memberCode.value = 'MB-' + Math.floor(100000 + Math.random() * 900000)
  fullName.value = ''
  phone.value = ''
  email.value = ''
  gender.value = ''
  dateOfBirth.value = ''
  address.value = ''
  emergencyContactName.value = ''
  emergencyContactPhone.value = ''
  notes.value = ''
  memberStatus.value = 'active'
  memberBranchId.value = branches.value[0]?.id || ''
  memberCoachId.value = ''
  formErrors.value = {}
  isFormOpen.value = true
}

const openEditModal = (member: Member) => {
  editingMemberId.value = member.id || null
  dialogTitle.value = 'Edit Member Profile'
  memberCode.value = member.member_code || ''
  fullName.value = member.full_name || ''
  phone.value = member.phone || ''
  email.value = member.email || ''
  gender.value = member.gender || ''
  dateOfBirth.value = member.date_of_birth || ''
  address.value = member.address || ''
  emergencyContactName.value = member.emergency_contact_name || ''
  emergencyContactPhone.value = member.emergency_contact_phone || ''
  notes.value = member.notes || ''
  memberStatus.value = member.status || 'active'
  memberBranchId.value = member.branch_id || ''
  memberCoachId.value = member.assigned_coach_id || ''
  formErrors.value = {}
  isFormOpen.value = true
}

const openAssignModal = (member: Member) => {
  assignMemberId.value = member.id || null
  assignCoachIdVal.value = member.assigned_coach_id || ''
  assignError.value = ''
  isAssignOpen.value = true
}

const handleSave = async () => {
  formErrors.value = {}

  const payload = {
    member_code: memberCode.value,
    full_name: fullName.value,
    phone: phone.value,
    email: email.value || null,
    gender: gender.value || null,
    date_of_birth: dateOfBirth.value || null,
    address: address.value || null,
    emergency_contact_name: emergencyContactName.value || null,
    emergency_contact_phone: emergencyContactPhone.value || null,
    notes: notes.value || null,
    status: memberStatus.value,
    branch_id: memberBranchId.value,
    assigned_coach_id: memberCoachId.value || null,
  }

  try {
    if (editingMemberId.value) {
      await updateMember({ id: editingMemberId.value, payload })
      toast.success('Member profile updated successfully!')
    } else {
      await createMember(payload)
      toast.success('Member profile created successfully!')
    }
    isFormOpen.value = false
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      const apiErrors = err.response.data.errors
      Object.keys(apiErrors).forEach((key) => {
        formErrors.value[key] = apiErrors[key][0]
      })
      toast.error('Validation failed. Please review form inputs.')
    } else {
      toast.error(err.response?.data?.message || 'Failed to save member profile')
    }
  }
}

const promptDelete = (id: string) => {
  memberIdToDelete.value = id
  isDeleteConfirmOpen.value = true
}

const handleConfirmDelete = async () => {
  if (!memberIdToDelete.value) return
  isDeleting.value = true
  try {
    await deleteMember(memberIdToDelete.value)
    toast.success('Member profile deleted successfully!')
    isDeleteConfirmOpen.value = false
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to delete member profile')
  } finally {
    isDeleting.value = false
    memberIdToDelete.value = null
  }
}

const handleAssignCoachSubmit = async () => {
  if (!assignMemberId.value) return

  isAssigningCoachVal.value = true
  assignError.value = ''
  try {
    await assignCoach({ id: assignMemberId.value, coachId: assignCoachIdVal.value || null })
    toast.success('Fitness coach assigned successfully!')
    isAssignOpen.value = false
  } catch (err: any) {
    assignError.value = err.response?.data?.message || 'Failed to assign coach.'
    toast.error('Failed to assign fitness coach.')
  } finally {
    isAssigningCoachVal.value = false
  }
}
</script>

<template>
  <AdminLayout>
    <div class="space-y-4">
      <PageHeader
        title="Members"
        subtitle="Manage fitness member accounts, contact snapshot records, and assigned personal coaches."
        :breadcrumbs="breadcrumbs"
      >
        <template #actions>
          <Button @click="openAddModal" class="h-9">
            <Plus class="h-4 w-4 mr-2" /> Add Member
          </Button>
        </template>
      </PageHeader>

      <!-- Filter bar and search -->
      <FilterBar :hasActiveFilters="!!search || !!status || !!branchId || !!coachId" @clear="search = ''; status = undefined; branchId = undefined; coachId = undefined">
        <SearchInput v-model="search" placeholder="Search member code, name, or phone..." />
        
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

        <select
          v-model="coachId"
          class="h-9 rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
        >
          <option :value="undefined">All Coaches</option>
          <option v-for="coach in coaches" :key="coach.id" :value="coach.id">
            {{ coach.user?.name || 'Coach' }}
          </option>
        </select>
      </FilterBar>

      <!-- Premium DataTable -->
      <DataTable
        :columns="columns"
        :items="members"
        :isLoading="isLoading"
        :searchQuery="search"
        emptyTitle="No Members Found"
        emptyDescription="We couldn't find any member accounts matching your query parameter filters."
      >
        <!-- Custom code cell -->
        <template #cell(member_code)="{ value }">
          <span class="font-mono text-xs font-bold text-zinc-900 bg-zinc-50 border border-zinc-150 rounded px-1.5 py-0.5">{{ value }}</span>
        </template>

        <!-- Custom branch cell -->
        <template #cell(branch_id)="{ value }">
          <span class="text-xs font-semibold text-zinc-555">{{ branches.find(b => b.id === value)?.name || '-' }}</span>
        </template>

        <!-- Custom assigned coach cell -->
        <template #cell(assigned_coach_id)="{ value }">
          <span class="text-xs font-semibold text-zinc-650">{{ coaches.find(c => c.id === value)?.user?.name || 'No Coach Assigned' }}</span>
        </template>

        <!-- Custom status badge cell -->
        <template #cell(status)="{ value }">
          <StatusBadge :status="value" />
        </template>

        <!-- Custom action slots -->
        <template #cell(actions)="{ item }">
          <div class="flex items-center justify-end space-x-1.5" @click.stop>
            <button
              @click="openAssignModal(item)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
              title="Assign Personal Coach"
            >
              <UserRoundCheck class="h-4 w-4" />
            </button>
            <button
              @click="openEditModal(item)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
              title="Edit Member"
            >
              <Edit2 class="h-4 w-4" />
            </button>
            <button
              @click="promptDelete(item.id!)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
              title="Delete Member"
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
      <Dialog :isOpen="isFormOpen" :title="dialogTitle" @close="isFormOpen = false" size="lg">
        <form @submit.prevent="handleSave" class="space-y-4 font-sans">
          <SectionTitle title="Account Identity" description="Unique membership code generation and full name parameters." />

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Input
              label="Member Code"
              v-model="memberCode"
              required
              disabled
              placeholder="Auto-generated"
              :error="formErrors.member_code"
            />
            <Input
              label="Full Name"
              v-model="fullName"
              required
              placeholder="e.g. Nguyen Van A"
              :error="formErrors.full_name"
            />
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Input
              label="Phone Number"
              v-model="phone"
              required
              placeholder="e.g. 0901234567"
              :error="formErrors.phone"
            />
            <Input
              label="Email Address"
              type="email"
              v-model="email"
              placeholder="e.g. member@fitx.vn"
              :error="formErrors.email"
            />
          </div>

          <SectionTitle title="Biographical Parameters" description="Gender parameters, date of birth tracking, and residential address." />

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="space-y-1">
              <label class="text-sm font-semibold text-zinc-900 block">Gender</label>
              <select
                v-model="gender"
                class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
              >
                <option value="">Choose Gender</option>
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="other">Other</option>
              </select>
            </div>

            <Input
              label="Date of Birth"
              type="date"
              v-model="dateOfBirth"
              :error="formErrors.date_of_birth"
            />

            <div class="space-y-1">
              <label class="text-sm font-semibold text-zinc-900 block">Membership Status</label>
              <select
                v-model="memberStatus"
                class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
              >
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
          </div>

          <Input
            label="Address"
            v-model="address"
            placeholder="e.g. 123 Street, District 1"
            :error="formErrors.address"
          />

          <SectionTitle title="Emergency & Assignments" description="Specify an emergency contact and branch alignment mappings." />

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Input
              label="Emergency Contact Name"
              v-model="emergencyContactName"
              placeholder="e.g. Spouse, Parent"
              :error="formErrors.emergency_contact_name"
            />
            <Input
              label="Emergency Contact Phone"
              v-model="emergencyContactPhone"
              placeholder="e.g. 0909876543"
              :error="formErrors.emergency_contact_phone"
            />
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1">
              <label class="text-sm font-semibold text-zinc-900 block">Branch Assignment</label>
              <select
                v-model="memberBranchId"
                required
                class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
              >
                <option v-for="branch in branches" :key="branch.id" :value="branch.id">
                  {{ branch.name }}
                </option>
              </select>
            </div>

            <div class="space-y-1">
              <label class="text-sm font-semibold text-zinc-900 block">Assigned Coach (Optional)</label>
              <select
                v-model="memberCoachId"
                class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
              >
                <option value="">No Coach Assigned</option>
                <option v-for="coach in coaches" :key="coach.id" :value="coach.id">
                  {{ coach.user?.name || 'Coach' }}
                </option>
              </select>
            </div>
          </div>

          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">General Notes</label>
            <textarea
              v-model="notes"
              placeholder="Any health notes or fitness considerations..."
              rows="2"
              class="flex w-full rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 focus:ring-1"
            ></textarea>
          </div>
        </form>
        <template #footer>
          <Button variant="outline" @click="isFormOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleSave" :loading="isCreating || isUpdating">Save Profile</Button>
        </template>
      </Dialog>

      <!-- Coach Assignment Dialog -->
      <Dialog :isOpen="isAssignOpen" title="Assign Personal Coach" @close="isAssignOpen = false" size="sm">
        <div class="space-y-4">
          <p class="text-xs text-zinc-500 font-sans leading-relaxed">Select a registered personal coach to assign to this member profile for training sessions.</p>
          <div v-if="assignError" class="text-xs text-rose-500 font-semibold bg-rose-50 p-2.5 rounded border border-rose-200">
            {{ assignError }}
          </div>

          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Coach Assignment</label>
            <select
              v-model="assignCoachIdVal"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option value="">No Coach Assigned</option>
              <option v-for="coach in coaches" :key="coach.id" :value="coach.id">
                {{ coach.user?.name || 'Coach' }} ({{ coach.employee_code }})
              </option>
            </select>
          </div>
        </div>
        <template #footer>
          <Button variant="outline" @click="isAssignOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleAssignCoachSubmit" :loading="isAssigningCoachVal">Assign Coach</Button>
        </template>
      </Dialog>

      <!-- Confirmation Delete -->
      <ConfirmDialog
        :isOpen="isDeleteConfirmOpen"
        title="Delete Member Profile"
        message="Are you sure you want to delete this member profile? The contract association will be preserved but they will be marked deactivated."
        confirmText="Delete Member"
        variant="destructive"
        :loading="isDeleting"
        @confirm="handleConfirmDelete"
        @close="isDeleteConfirmOpen = false"
      />
    </div>
  </AdminLayout>
</template>
