import { apiClient } from '@/api/client'
import type { Member } from '@/services/member.service'
import type { Package } from '@/services/package.service'

export interface User {
  id: string
  name: string
  email: string
  phone?: string
  role: 'super_admin' | 'manager' | 'coach' | 'member'
  status: 'active' | 'inactive'
  branch_id?: string | null
}

export interface PackagePause {
  id?: string
  member_package_id: string
  paused_from: string
  paused_to?: string | null
  status: 'active' | 'ended'
  reason?: string | null
  created_at?: string
  updated_at?: string
}

export interface Membership {
  id?: string
  contract_number?: string
  member_id: string
  package_id: string
  coach_id?: string | null
  price_paid?: number | string
  remaining_sessions?: number
  start_date: string
  end_date?: string
  status?: 'pending' | 'active' | 'frozen' | 'expired' | 'cancelled'
  payment_status?: 'pending' | 'paid' | 'partial' | 'refunded'
  notes?: string | null
  member?: Member
  plan?: Package
  coach?: User
  pauses?: PackagePause[]
  created_at?: string
  updated_at?: string
}

export interface MembershipListParams {
  search?: string
  status?: 'pending' | 'active' | 'frozen' | 'expired' | 'cancelled'
  branch_id?: string
  member_id?: string
  coach_id?: string
  sort_by?: string
  sort_order?: 'asc' | 'desc'
  per_page?: number
  page?: number
}

export interface MembershipListResponse {
  status: string
  message: string
  data: Membership[]
  meta?: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface MembershipDetailResponse {
  status: string
  message: string
  data: Membership
}

export const MembershipService = {
  async list(params?: MembershipListParams): Promise<MembershipListResponse> {
    const response = await apiClient.get<MembershipListResponse>('/memberships', { params })
    return response.data
  },

  async get(id: string): Promise<MembershipDetailResponse> {
    const response = await apiClient.get<MembershipDetailResponse>(`/memberships/${id}`)
    return response.data
  },

  async create(payload: Omit<Membership, 'id' | 'contract_number' | 'created_at' | 'updated_at'>): Promise<MembershipDetailResponse> {
    const response = await apiClient.post<MembershipDetailResponse>('/memberships', payload)
    return response.data
  },

  async update(id: string, payload: Partial<Membership>): Promise<MembershipDetailResponse> {
    const response = await apiClient.put<MembershipDetailResponse>(`/memberships/${id}`, payload)
    return response.data
  },

  async renew(id: string, payload: { package_id?: string; price_paid?: number | string; coach_id?: string | null; payment_status?: string; notes?: string }): Promise<MembershipDetailResponse> {
    const response = await apiClient.post<MembershipDetailResponse>(`/memberships/${id}/renew`, payload)
    return response.data
  },

  async freeze(id: string, payload: { reason?: string }): Promise<MembershipDetailResponse> {
    const response = await apiClient.post<MembershipDetailResponse>(`/memberships/${id}/freeze`, payload)
    return response.data
  },

  async unfreeze(id: string): Promise<MembershipDetailResponse> {
    const response = await apiClient.post<MembershipDetailResponse>(`/memberships/${id}/unfreeze`)
    return response.data
  },

  async cancel(id: string): Promise<MembershipDetailResponse> {
    const response = await apiClient.post<MembershipDetailResponse>(`/memberships/${id}/cancel`)
    return response.data
  },

  async delete(id: string): Promise<{ status: string; message: string }> {
    const response = await apiClient.delete<{ status: string; message: string }>(`/memberships/${id}`)
    return response.data
  }
}
