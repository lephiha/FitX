import type { RouteRecordRaw } from 'vue-router'
import type { PermissionType } from '@/composables/usePermission'

export interface RouteMetaWithAuth {
  requiresAuth?: boolean
  guestOnly?: boolean
  requiredPermission?: PermissionType
}

// Extend Vue Router types to allow custom metadata
declare module 'vue-router' {
  interface RouteMeta extends RouteMetaWithAuth {}
}

export const routes: RouteRecordRaw[] = [
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/views/LoginView.vue'),
    meta: {
      guestOnly: true,
    },
  },
  {
    path: '/',
    redirect: '/dashboard',
  },
  {
    path: '/dashboard',
    name: 'Dashboard',
    component: () => import('@/views/DashboardView.vue'),
    meta: {
      requiresAuth: true,
    },
  },
  {
    path: '/branches',
    name: 'BranchManagement',
    component: () => import('@/views/BranchManagementView.vue'),
    meta: {
      requiresAuth: true,
      requiredPermission: 'manage_branches', // Only super_admin
    },
  },
  {
    path: '/users',
    name: 'UserManagement',
    component: () => import('@/views/UserManagementView.vue'),
    meta: {
      requiresAuth: true,
      requiredPermission: 'manage_users', // super_admin & manager
    },
  },
  {
    path: '/coaches',
    name: 'CoachManagement',
    component: () => import('@/views/CoachManagementView.vue'),
    meta: {
      requiresAuth: true,
      requiredPermission: 'manage_coaches', // super_admin & manager
    },
  },
  {
    path: '/members',
    name: 'MemberManagement',
    component: () => import('@/views/MemberManagementView.vue'),
    meta: {
      requiresAuth: true,
      requiredPermission: 'manage_members', // super_admin, manager & coach
    },
  },
  {
    path: '/packages',
    name: 'PackageManagement',
    component: () => import('@/views/PackageManagementView.vue'),
    meta: {
      requiresAuth: true,
      requiredPermission: 'manage_packages', // super_admin & manager
    },
  },
  {
    path: '/memberships',
    name: 'MembershipManagement',
    component: () => import('@/views/MembershipManagementView.vue'),
    meta: {
      requiresAuth: true,
      requiredPermission: 'manage_memberships', // super_admin & manager
    },
  },
  {
    path: '/bookings',
    name: 'BookingManagement',
    component: () => import('@/views/BookingManagementView.vue'),
    meta: {
      requiresAuth: true,
      requiredPermission: 'manage_bookings', // super_admin & manager
    },
  },
  {
    path: '/schedules',
    name: 'CoachSchedule',
    component: () => import('@/views/CoachScheduleView.vue'),
    meta: {
      requiresAuth: true,
      requiredPermission: 'manage_schedules', // super_admin, manager & coach
    },
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/dashboard',
  },
]
