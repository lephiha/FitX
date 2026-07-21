import { apiClient } from '@/api/client'

export interface DashboardStats {
  total_members: number
  active_memberships: number
  total_coaches: number
  today_checkins: number
  expiring_memberships: number
  today_bookings?: number
  today_attendance?: number
  upcoming_bookings?: number
  completed_bookings?: number
  cancelled_bookings?: number
  no_show_count?: number
  coach_utilization?: number
  booking_occupancy?: number
}

export interface DashboardStatsResponse {
  status: string
  message: string
  data: DashboardStats
}

export const DashboardService = {
  async getStats(branchId?: string): Promise<DashboardStatsResponse> {
    const response = await apiClient.get<DashboardStatsResponse>('/dashboard/stats', {
      params: branchId ? { branch_id: branchId } : undefined
    })
    return response.data
  }
}
