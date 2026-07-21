import { apiClient } from '@/api/client'

export interface Member {
  id?: string
  member_code: string
  full_name: string
  phone: string
  email?: string | null
  gender?: 'male' | 'female' | 'other' | null
  date_of_birth?: string | null
  address?: string | null
  emergency_contact_name?: string | null
  emergency_contact_phone?: string | null
  avatar_url?: string | null
  status?: 'active' | 'inactive'
  branch_id: string
  assigned_coach_id?: string | null
  notes?: string | null
  created_at?: string
  updated_at?: string
}

export interface MemberListParams {
  search?: string
  status?: 'active' | 'inactive'
  branch_id?: string
  assigned_coach_id?: string
  sort_by?: string
  sort_order?: 'asc' | 'desc'
  per_page?: number
  page?: number
}

export interface MemberListResponse {
  status: string
  message: string
  data: Member[]
  meta?: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export const MemberService = {
  async list(params?: MemberListParams): Promise<MemberListResponse> {
    const response = await apiClient.get<MemberListResponse>('/members', { params })
    return response.data
  },

  async get(id: string): Promise<{ status?: string; message?: string; data?: Member }> {
    const response = await apiClient.get<{ status?: string; message?: string; data?: Member }>(`/members/${id}`)
    return response.data
  },

  async create(payload: Omit<Member, 'id' | 'created_at' | 'updated_at'>): Promise<{ status?: string; message?: string; data?: Member }> {
    const response = await apiClient.post<{ status?: string; message?: string; data?: Member }>('/members', payload)
    return response.data
  },

  async update(id: string, payload: Partial<Member>): Promise<{ status?: string; message?: string; data?: Member }> {
    const response = await apiClient.put<{ status?: string; message?: string; data?: Member }>(`/members/${id}`, payload)
    return response.data
  },

  async delete(id: string): Promise<{ status?: string; message?: string }> {
    const response = await apiClient.delete<{ status?: string; message?: string }>(`/members/${id}`)
    return response.data
  },

  async assignCoach(id: string, coachId: string | null): Promise<{ status?: string; message?: string; data?: Member }> {
    const response = await apiClient.post<{ status?: string; message?: string; data?: Member }>(`/members/${id}/assign-coach`, {
      assigned_coach_id: coachId
    })
    return response.data
  }
}
