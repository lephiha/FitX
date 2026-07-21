import { apiClient } from '@/api/client'

export interface Checkin {
  id: string
  member_id: string
  branch_id: string
  checkin_time: string
  checkout_time?: string | null
  member?: {
    id: string
    full_name: string
    member_code: string
    phone?: string
    email?: string
  }
  branch?: {
    id: string
    name: string
    code?: string
  }
  created_at?: string
  updated_at?: string
}

export interface CheckinListParams {
  search?: string
  branch_id?: string
  member_id?: string
  date?: string
  sort_by?: string
  sort_order?: 'asc' | 'desc'
  per_page?: number
  page?: number
}

export interface CheckinListResponse {
  status: string
  message: string
  data: Checkin[]
  meta?: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface CheckinDetailResponse {
  status: string
  message: string
  data: Checkin
}

export const CheckinService = {
  async list(params?: CheckinListParams): Promise<CheckinListResponse> {
    const response = await apiClient.get<CheckinListResponse>('/checkins/history', { params })
    return response.data
  },

  async checkin(payload: { member_id: string; branch_id?: string }): Promise<CheckinDetailResponse> {
    const response = await apiClient.post<CheckinDetailResponse>('/checkins', payload)
    return response.data
  },

  async checkout(id: string): Promise<CheckinDetailResponse> {
    const response = await apiClient.post<CheckinDetailResponse>(`/checkins/${id}/checkout`)
    return response.data
  }
}
