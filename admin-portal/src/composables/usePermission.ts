import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'

export type PermissionType =
  | 'manage_users'
  | 'manage_branches'
  | 'manage_coaches'
  | 'manage_schedules'
  | 'manage_members'
  | 'manage_packages'
  | 'manage_memberships'
  | 'manage_bookings'

type RoleType = 'super_admin' | 'manager' | 'coach' | 'member'

const rolePermissions: Record<RoleType, PermissionType[]> = {
  super_admin: ['manage_branches', 'manage_users', 'manage_coaches', 'manage_schedules', 'manage_members', 'manage_packages', 'manage_memberships', 'manage_bookings'],
  manager: ['manage_users', 'manage_coaches', 'manage_schedules', 'manage_members', 'manage_packages', 'manage_memberships', 'manage_bookings'],
  coach: ['manage_schedules', 'manage_members'],
  member: [],
}

export function usePermission() {
  const authStore = useAuthStore()

  const can = (permission: PermissionType): boolean => {
    const role = authStore.currentRole as RoleType | null
    if (!role) return false
    return rolePermissions[role]?.includes(permission) || false
  }

  const permissions = computed(() => {
    const role = authStore.currentRole as RoleType | null
    if (!role) return []
    return rolePermissions[role] || []
  })

  return {
    can,
    permissions,
  }
}
