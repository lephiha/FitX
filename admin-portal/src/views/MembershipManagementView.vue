<script setup lang="ts">
import { ref, watch } from 'vue'
import { useMemberships } from '@/composables/useMemberships'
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
import type { Membership } from '@/services/membership.service'
import {
  Edit2,
  Plus,
  RefreshCw,
  Pause,
  Play,
  XCircle,
  Clock,
  Calendar
} from 'lucide-vue-next'

const {
  memberships,
  meta,
  members,
  packages,
  coaches,
  branches,
  isLoading,
  search,
  status,
  branchId,
  page,
  createMembership,
  isCreating,
  updateMembership,
  isUpdating,
  renewMembership,
  isRenewing,
  freezeMembership,
  isFreezing,
  unfreezeMembership,
  cancelMembership
} = useMemberships()

const toast = useToastStore()

// Modal states
const isRegisterOpen = ref(false)
const isEditOpen = ref(false)
const isRenewOpen = ref(false)
const isFreezeOpen = ref(false)

// Confirmation dialog states (for unfreeze and cancel actions)
const isConfirmActionOpen = ref(false)
const confirmActionTitle = ref('')
const confirmActionMessage = ref('')
const confirmActionType = ref<'unfreeze' | 'cancel' | null>(null)
const confirmActionId = ref<string | null>(null)
const isPerformingAction = ref(false)

// Currently selected/editing membership ID
const activeMembershipId = ref<string | null>(null)
const activeMembership = ref<Membership | null>(null)

// Form fields for Register (Add)
const regMemberId = ref('')
const regPackageId = ref('')
const regCoachId = ref<string | null>('')
const regPricePaid = ref('0.00')
const regStartDate = ref(new Date().toISOString().split('T')[0])
const regPaymentStatus = ref<'pending' | 'paid' | 'partial' | 'refunded'>('paid')
const regNotes = ref('')
const regErrors = ref<Record<string, string>>({})

// Form fields for Edit
const editCoachId = ref<string | null>('')
const editPricePaid = ref('0.00')
const editPaymentStatus = ref<'pending' | 'paid' | 'partial' | 'refunded'>('paid')
const editNotes = ref('')
const editErrors = ref<Record<string, string>>({})

// Form fields for Renew
const renewPackageId = ref('')
const renewCoachId = ref<string | null>('')
const renewPricePaid = ref('0.00')
const renewPaymentStatus = ref<'pending' | 'paid' | 'partial' | 'refunded'>('paid')
const renewNotes = ref('')
const renewErrors = ref<Record<string, string>>({})

// Form fields for Freeze
const freezeReason = ref('')
const freezeErrors = ref<Record<string, string>>({})

// Watch Register Package changes to update default price
watch(regPackageId, (newPkgId) => {
  const pkg = packages.value.find((p) => p.id === newPkgId)
  if (pkg) {
    regPricePaid.value = String(pkg.price)
  }
})

// Watch Renew Package changes to update default price
watch(renewPackageId, (newPkgId) => {
  const pkg = packages.value.find((p) => p.id === newPkgId)
  if (pkg) {
    renewPricePaid.value = String(pkg.price)
  }
})

// Open Register Modal
const openRegisterModal = () => {
  regMemberId.value = members.value[0]?.id || ''
  regPackageId.value = packages.value[0]?.id || ''
  regCoachId.value = ''
  
  const defaultPkg = packages.value[0]
  regPricePaid.value = defaultPkg ? String(defaultPkg.price) : '0.00'
  regStartDate.value = new Date().toISOString().split('T')[0]
  regPaymentStatus.value = 'paid'
  regNotes.value = ''
  regErrors.value = {}
  isRegisterOpen.value = true
}

// Open Edit Modal
const openEditModal = (membership: Membership) => {
  activeMembershipId.value = membership.id || null
  editCoachId.value = membership.coach_id || ''
  editPricePaid.value = String(membership.price_paid) || '0.00'
  editPaymentStatus.value = membership.payment_status || 'pending'
  editNotes.value = membership.notes || ''
  editErrors.value = {}
  isEditOpen.value = true
}

// Open Renew Modal
const openRenewModal = (membership: Membership) => {
  activeMembershipId.value = membership.id || null
  activeMembership.value = membership
  renewPackageId.value = membership.package_id || ''
  renewCoachId.value = membership.coach_id || ''
  
  const currentPkg = packages.value.find((p) => p.id === membership.package_id)
  renewPricePaid.value = currentPkg ? String(currentPkg.price) : '0.00'
  renewPaymentStatus.value = 'paid'
  renewNotes.value = ''
  renewErrors.value = {}
  isRenewOpen.value = true
}

// Open Freeze Modal
const openFreezeModal = (membership: Membership) => {
  activeMembershipId.value = membership.id || null
  freezeReason.value = ''
  freezeErrors.value = {}
  isFreezeOpen.value = true
}

// Submissions
const handleRegister = async () => {
  regErrors.value = {}
  const payload = {
    member_id: regMemberId.value,
    package_id: regPackageId.value,
    coach_id: regCoachId.value || null,
    price_paid: Number(regPricePaid.value),
    start_date: regStartDate.value,
    payment_status: regPaymentStatus.value,
    notes: regNotes.value || null
  }

  try {
    await createMembership(payload)
    toast.success('Membership registered successfully!')
    isRegisterOpen.value = false
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      const apiErrors = err.response.data.errors
      Object.keys(apiErrors).forEach((key) => {
        regErrors.value[key] = apiErrors[key][0]
      })
      toast.error('Validation failed. Please review fields.')
    } else {
      toast.error(err.response?.data?.message || 'Failed to register membership.')
    }
  }
}

const handleEditSave = async () => {
  if (!activeMembershipId.value) return
  editErrors.value = {}
  
  const payload = {
    coach_id: editCoachId.value || null,
    price_paid: Number(editPricePaid.value),
    payment_status: editPaymentStatus.value,
    notes: editNotes.value || null
  }

  try {
    await updateMembership({ id: activeMembershipId.value, payload })
    toast.success('Membership updated successfully!')
    isEditOpen.value = false
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      const apiErrors = err.response.data.errors
      Object.keys(apiErrors).forEach((key) => {
        editErrors.value[key] = apiErrors[key][0]
      })
      toast.error('Validation failed. Please check inputs.')
    } else {
      toast.error(err.response?.data?.message || 'Failed to update membership.')
    }
  }
}

const handleRenewSave = async () => {
  if (!activeMembershipId.value) return
  renewErrors.value = {}

  const payload = {
    package_id: renewPackageId.value,
    coach_id: renewCoachId.value || null,
    price_paid: Number(renewPricePaid.value),
    payment_status: renewPaymentStatus.value,
    notes: renewNotes.value || undefined
  }

  try {
    await renewMembership({ id: activeMembershipId.value, payload })
    toast.success('Membership contract renewed successfully!')
    isRenewOpen.value = false
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      const apiErrors = err.response.data.errors
      Object.keys(apiErrors).forEach((key) => {
        renewErrors.value[key] = apiErrors[key][0]
      })
      toast.error('Validation failed. Please check fields.')
    } else {
      toast.error(err.response?.data?.message || 'Failed to renew membership.')
    }
  }
}

const handleFreezeSave = async () => {
  if (!activeMembershipId.value) return
  freezeErrors.value = {}

  try {
    await freezeMembership({
      id: activeMembershipId.value,
      payload: { reason: freezeReason.value || undefined }
    })
    toast.success('Membership contract frozen successfully!')
    isFreezeOpen.value = false
  } catch (err: any) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      const apiErrors = err.response.data.errors
      Object.keys(apiErrors).forEach((key) => {
        freezeErrors.value[key] = apiErrors[key][0]
      })
      toast.error('Validation failed. Please state a reason.')
    } else {
      toast.error(err.response?.data?.message || 'Failed to freeze membership.')
    }
  }
}

const promptUnfreeze = (id: string) => {
  confirmActionId.value = id
  confirmActionType.value = 'unfreeze'
  confirmActionTitle.value = 'Resume Membership Contract'
  confirmActionMessage.value = 'Are you sure you want to unfreeze/resume this membership contract? The end date will be shifted by the duration of the freeze pause.'
  isConfirmActionOpen.value = true
}

const promptCancel = (id: string) => {
  confirmActionId.value = id
  confirmActionType.value = 'cancel'
  confirmActionTitle.value = 'Cancel Membership Contract'
  confirmActionMessage.value = 'Are you sure you want to cancel this membership? This will immediately disable member checkins and booking privileges.'
  isConfirmActionOpen.value = true
}

const executeAction = async () => {
  if (!confirmActionId.value || !confirmActionType.value) return
  isPerformingAction.value = true
  try {
    if (confirmActionType.value === 'unfreeze') {
      await unfreezeMembership(confirmActionId.value)
      toast.success('Membership unfrozen successfully.')
    } else if (confirmActionType.value === 'cancel') {
      await cancelMembership(confirmActionId.value)
      toast.success('Membership contract cancelled.')
    }
    isConfirmActionOpen.value = false
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Failed to perform contract state transition.')
  } finally {
    isPerformingAction.value = false
    confirmActionId.value = null
    confirmActionType.value = null
  }
}

const breadcrumbs = [
  { label: 'Gym Settings', to: { name: 'Dashboard' } },
  { label: 'Memberships' }
]

const columns = [
  { key: 'contract_number', label: 'Contract #', sortable: true },
  { key: 'member', label: 'Member' },
  { key: 'plan', label: 'Membership Plan' },
  { key: 'coach', label: 'Personal Trainer' },
  { key: 'price_paid', label: 'Paid & Status' },
  { key: 'validity', label: 'Validity Duration' },
  { key: 'status', label: 'Status', align: 'center' as const },
  { key: 'actions', label: 'Actions', align: 'right' as const }
]
</script>

<template>
  <AdminLayout>
    <div class="space-y-4 font-sans">
      <PageHeader
        title="Memberships"
        subtitle="Manage member contracts, renewals, freeze pauses, and payments."
        :breadcrumbs="breadcrumbs"
      >
        <template #actions>
          <Button @click="openRegisterModal" class="h-9">
            <Plus class="h-4 w-4 mr-2" /> Register Member
          </Button>
        </template>
      </PageHeader>

      <!-- Filter bar and search -->
      <FilterBar :hasActiveFilters="!!search || !!status || !!branchId" @clear="search = ''; status = undefined; branchId = undefined">
        <SearchInput v-model="search" placeholder="Search contract number..." />

        <select
          v-model="status"
          class="h-9 rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
        >
          <option :value="undefined">All Statuses</option>
          <option value="pending">Pending</option>
          <option value="active">Active</option>
          <option value="frozen">Frozen</option>
          <option value="expired">Expired</option>
          <option value="cancelled">Cancelled</option>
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
        :items="memberships"
        :isLoading="isLoading"
        :searchQuery="search"
        emptyTitle="No Memberships Found"
        emptyDescription="We couldn't find any contracts matching your query."
      >
        <!-- Custom contract number cell -->
        <template #cell(contract_number)="{ value }">
          <span class="font-mono text-xs font-bold text-zinc-900 bg-zinc-50 border border-zinc-150 rounded px-1.5 py-0.5">{{ value }}</span>
        </template>

        <!-- Custom member details cell -->
        <template #cell(member)="{ item }">
          <div class="font-semibold text-zinc-900">{{ item.member?.full_name || '-' }}</div>
          <div class="text-xs text-zinc-450 font-sans mt-0.5">{{ item.member?.phone }}</div>
        </template>

        <!-- Custom plan details cell -->
        <template #cell(plan)="{ item }">
          <div class="font-semibold text-zinc-800">{{ item.plan?.name || '-' }}</div>
          <div class="text-xs text-zinc-450 font-sans mt-0.5">
            Duration: {{ item.plan?.duration_months }} mo | Sessions: 
            <span v-if="item.plan?.sessions_count === 0" class="italic font-bold">Unlimited</span>
            <span v-else class="font-bold text-zinc-700">{{ item.remaining_sessions }} / {{ item.plan?.sessions_count }} left</span>
          </div>
        </template>

        <!-- Custom trainer cell -->
        <template #cell(coach)="{ value }">
          <span class="text-xs font-semibold text-zinc-650">{{ value?.name || 'Facilities Only' }}</span>
        </template>

        <!-- Custom price paid & status cell -->
        <template #cell(price_paid)="{ item }">
          <div class="font-bold text-zinc-900">${{ Number(item.price_paid).toFixed(2) }}</div>
          <span
            class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold tracking-wider border uppercase mt-1.5"
            :class="{
              'bg-emerald-50 text-emerald-700 border-emerald-250': item.payment_status === 'paid',
              'bg-amber-50 text-amber-700 border-amber-205': item.payment_status === 'pending',
              'bg-orange-50 text-orange-705 border-orange-200': item.payment_status === 'partial',
              'bg-purple-50 text-purple-700 border-purple-250': item.payment_status === 'refunded',
            }"
          >
            {{ item.payment_status }}
          </span>
        </template>

        <!-- Custom validity cell -->
        <template #cell(validity)="{ item }">
          <div class="flex items-center space-x-1.5 text-xs text-zinc-550 font-semibold">
            <Calendar class="h-3.5 w-3.5 text-zinc-400 shrink-0" />
            <span>{{ item.start_date }}</span>
          </div>
          <div class="flex items-center space-x-1.5 text-xs text-zinc-400 font-semibold mt-1">
            <Clock class="h-3.5 w-3.5 text-zinc-300 shrink-0" />
            <span>{{ item.end_date }}</span>
          </div>
        </template>

        <!-- Custom status cell -->
        <template #cell(status)="{ value }">
          <StatusBadge :status="value" />
        </template>

        <!-- Custom actions cell -->
        <template #cell(actions)="{ item }">
          <div class="flex items-center justify-end space-x-1" @click.stop>
            <button
              @click="openEditModal(item)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
              title="Edit Details"
            >
              <Edit2 class="h-4 w-4" />
            </button>
            <button
              v-if="item.status === 'active' || item.status === 'expired'"
              @click="openRenewModal(item)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-blue-600 hover:bg-blue-50 transition-colors cursor-pointer"
              title="Renew Contract Plan"
            >
              <RefreshCw class="h-4 w-4" />
            </button>
            <button
              v-if="item.status === 'active'"
              @click="openFreezeModal(item)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-amber-600 hover:bg-amber-50 transition-colors cursor-pointer"
              title="Freeze / Pause Contract"
            >
              <Pause class="h-4 w-4" />
            </button>
            <button
              v-if="item.status === 'frozen'"
              @click="promptUnfreeze(item.id!)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-emerald-600 hover:bg-emerald-50 transition-colors cursor-pointer"
              title="Resume / Unfreeze"
            >
              <Play class="h-4 w-4" />
            </button>
            <button
              v-if="item.status !== 'cancelled'"
              @click="promptCancel(item.id!)"
              class="inline-flex p-1.5 rounded-md text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
              title="Cancel Contract"
            >
              <XCircle class="h-4 w-4" />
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

      <!-- Dialog: Register Contract -->
      <Dialog :isOpen="isRegisterOpen" title="Register New Membership" @close="isRegisterOpen = false" size="md">
        <form @submit.prevent="handleRegister" class="space-y-4">
          <SectionTitle title="Identity Alignment" description="Link member, select plan package, and assign a personal coach." />

          <!-- Member Selection -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Select Member</label>
            <select
              v-model="regMemberId"
              required
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option v-for="member in members" :key="member.id" :value="member.id">
                {{ member.full_name }} ({{ member.phone }})
              </option>
            </select>
            <p v-if="regErrors.member_id" class="text-xs text-rose-500 font-semibold">{{ regErrors.member_id }}</p>
          </div>

          <!-- Plan/Package Selection -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Select Membership Plan</label>
            <select
              v-model="regPackageId"
              required
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option v-for="pkg in packages" :key="pkg.id" :value="pkg.id">
                {{ pkg.name }} (${{ pkg.price }} - {{ pkg.duration_months }} mo)
              </option>
            </select>
            <p v-if="regErrors.package_id" class="text-xs text-rose-500 font-semibold">{{ regErrors.package_id }}</p>
          </div>

          <!-- Coach/Personal Trainer Selection -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Assign Personal Trainer (Optional)</label>
            <select
              v-model="regCoachId"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option value="">None (Facilities Access Only)</option>
              <option v-for="coach in coaches" :key="coach.id" :value="coach.id">
                {{ coach.name }} ({{ coach.email }})
              </option>
            </select>
            <p v-if="regErrors.coach_id" class="text-xs text-rose-500 font-semibold">{{ regErrors.coach_id }}</p>
          </div>

          <SectionTitle title="Validity & Transactions" description="Paid price boundaries, payment status, and duration terms." />

          <!-- Price Paid & Start Date -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Input
              label="Price Paid ($ USD)"
              type="number"
              step="0.01"
              v-model="regPricePaid"
              required
              min="0"
              :error="regErrors.price_paid"
            />

            <Input
              label="Start Date"
              type="date"
              v-model="regStartDate"
              required
              :error="regErrors.start_date"
            />
          </div>

          <!-- Payment Status -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Payment Status</label>
            <select
              v-model="regPaymentStatus"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option value="pending">Pending</option>
              <option value="paid">Paid</option>
              <option value="partial">Partial</option>
              <option value="refunded">Refunded</option>
            </select>
            <p v-if="regErrors.payment_status" class="text-xs text-rose-500 font-semibold">{{ regErrors.payment_status }}</p>
          </div>

          <!-- Notes -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Contract Notes (Optional)</label>
            <textarea
              v-model="regNotes"
              placeholder="e.g. Needs specialized back injury plan or custom discount details..."
              rows="2"
              class="flex w-full rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
            ></textarea>
            <p v-if="regErrors.notes" class="text-xs text-rose-500 font-semibold">{{ regErrors.notes }}</p>
          </div>
        </form>
        <template #footer>
          <Button variant="outline" @click="isRegisterOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleRegister" :loading="isCreating">Register Member</Button>
        </template>
      </Dialog>

      <!-- Modal: Edit Contract Details -->
      <Dialog :isOpen="isEditOpen" title="Edit Contract Details" @close="isEditOpen = false" size="md">
        <form @submit.prevent="handleEditSave" class="space-y-4">
          <SectionTitle title="Contract Configuration" description="Edit price parameters, trainers, and payment statuses." />

          <!-- Coach Selection -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Assign Personal Trainer</label>
            <select
              v-model="editCoachId"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option value="">None (Facilities Access Only)</option>
              <option v-for="coach in coaches" :key="coach.id" :value="coach.id">
                {{ coach.name }} ({{ coach.email }})
              </option>
            </select>
            <p v-if="editErrors.coach_id" class="text-xs text-rose-500 font-semibold">{{ editErrors.coach_id }}</p>
          </div>

          <!-- Price Paid -->
          <Input
            label="Price Paid ($ USD)"
            type="number"
            step="0.01"
            v-model="editPricePaid"
            required
            min="0"
            :error="editErrors.price_paid"
          />

          <!-- Payment Status -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Payment Status</label>
            <select
              v-model="editPaymentStatus"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option value="pending">Pending</option>
              <option value="paid">Paid</option>
              <option value="partial">Partial</option>
              <option value="refunded">Refunded</option>
            </select>
            <p v-if="editErrors.payment_status" class="text-xs text-rose-500 font-semibold">{{ editErrors.payment_status }}</p>
          </div>

          <!-- Notes -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Contract Notes (Optional)</label>
            <textarea
              v-model="editNotes"
              placeholder="Enter notes..."
              rows="2"
              class="flex w-full rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
            ></textarea>
            <p v-if="editErrors.notes" class="text-xs text-rose-500 font-semibold">{{ editErrors.notes }}</p>
          </div>
        </form>
        <template #footer>
          <Button variant="outline" @click="isEditOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleEditSave" :loading="isUpdating">Save Changes</Button>
        </template>
      </Dialog>

      <!-- Modal: Renew Contract -->
      <Dialog :isOpen="isRenewOpen" title="Renew Membership Contract" @close="isRenewOpen = false" size="md">
        <form @submit.prevent="handleRenewSave" class="space-y-4">
          <!-- Member & Contract Info (Read-only) -->
          <div class="bg-zinc-50 border border-zinc-200 rounded-xl p-4 space-y-2 select-none shadow-xs">
            <div class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Target Contract Details</div>
            <div>
              <div class="text-sm font-bold text-zinc-900">{{ activeMembership?.member?.full_name }}</div>
              <div class="text-xs text-zinc-500 mt-0.5">
                Current Contract #: <span class="font-mono">{{ activeMembership?.contract_number }}</span>
              </div>
              <div class="text-xs text-zinc-550 mt-1 flex items-center gap-1 font-semibold">
                <Calendar class="h-3 w-3 text-zinc-400" />
                <span>Valid until: {{ activeMembership?.end_date }}</span>
              </div>
            </div>
          </div>

          <SectionTitle title="Renewal Specifications" description="Choose a new package plan to extend the membership duration." />

          <!-- Package/Plan Selection -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Select Renewal Plan</label>
            <select
              v-model="renewPackageId"
              required
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option v-for="pkg in packages" :key="pkg.id" :value="pkg.id">
                {{ pkg.name }} (${{ pkg.price }} - {{ pkg.duration_months }} mo)
              </option>
            </select>
            <p v-if="renewErrors.package_id" class="text-xs text-rose-500 font-semibold">{{ renewErrors.package_id }}</p>
          </div>

          <!-- Coach Selection -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Assign Personal Trainer</label>
            <select
              v-model="renewCoachId"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option value="">None (Facilities Access Only)</option>
              <option v-for="coach in coaches" :key="coach.id" :value="coach.id">
                {{ coach.name }} ({{ coach.email }})
              </option>
            </select>
            <p v-if="renewErrors.coach_id" class="text-xs text-rose-500 font-semibold">{{ renewErrors.coach_id }}</p>
          </div>

          <!-- Price Paid -->
          <Input
            label="Price Paid ($ USD)"
            type="number"
            step="0.01"
            v-model="renewPricePaid"
            required
            min="0"
            :error="renewErrors.price_paid"
          />

          <!-- Payment Status -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Payment Status</label>
            <select
              v-model="renewPaymentStatus"
              class="flex h-9 w-full rounded-md border border-zinc-200 bg-white px-3 py-1 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950 text-zinc-700"
            >
              <option value="pending">Pending</option>
              <option value="paid">Paid</option>
              <option value="partial">Partial</option>
              <option value="refunded">Refunded</option>
            </select>
            <p v-if="renewErrors.payment_status" class="text-xs text-rose-500 font-semibold">{{ renewErrors.payment_status }}</p>
          </div>

          <!-- Notes -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Renewal Notes (Optional)</label>
            <textarea
              v-model="renewNotes"
              placeholder="e.g. Member renewed with consecutive duration extension..."
              rows="2.5"
              class="flex w-full rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
            ></textarea>
            <p v-if="renewErrors.notes" class="text-xs text-rose-500 font-semibold">{{ renewErrors.notes }}</p>
          </div>
        </form>
        <template #footer>
          <Button variant="outline" @click="isRenewOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleRenewSave" :loading="isRenewing">Renew Contract</Button>
        </template>
      </Dialog>

      <!-- Modal: Freeze (Pause) Contract -->
      <Dialog :isOpen="isFreezeOpen" title="Freeze Membership Contract" @close="isFreezeOpen = false" size="md">
        <form @submit.prevent="handleFreezeSave" class="space-y-4">
          <p class="text-xs text-zinc-550 font-sans leading-relaxed select-none">
            Freezing will change the status of this contract to <strong>Frozen</strong> starting from today.
            Once resumed, the validity expiration date will be shifted to compensate for the freeze duration.
          </p>

          <!-- Reason -->
          <div class="space-y-1">
            <label class="text-sm font-semibold text-zinc-900 block">Reason for Freeze</label>
            <textarea
              v-model="freezeReason"
              required
              placeholder="e.g. Traveling for business, Medical recovery..."
              rows="3"
              class="flex w-full rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm shadow-xs focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-zinc-950"
            ></textarea>
            <p v-if="freezeErrors.reason" class="text-xs text-rose-500 font-semibold">{{ freezeErrors.reason }}</p>
          </div>
        </form>
        <template #footer>
          <Button variant="outline" @click="isFreezeOpen = false" class="mr-2">Cancel</Button>
          <Button @click="handleFreezeSave" :loading="isFreezing" variant="outline" class="border-amber-250 text-amber-700 bg-amber-50 hover:bg-amber-100 font-bold">
            Freeze Contract
          </Button>
        </template>
      </Dialog>

      <!-- Unified Confirmation Dialog for State Transitions -->
      <ConfirmDialog
        :isOpen="isConfirmActionOpen"
        :title="confirmActionTitle"
        :message="confirmActionMessage"
        confirmText="Confirm Action"
        :variant="confirmActionType === 'cancel' ? 'destructive' : 'primary'"
        :loading="isPerformingAction"
        @confirm="executeAction"
        @close="isConfirmActionOpen = false"
      />
    </div>
  </AdminLayout>
</template>
