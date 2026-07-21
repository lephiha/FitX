import { apiClient } from '@/api/client'

export interface Package {
  id?: string
  branch_id: string
  name: string
  description?: string | null
  duration_months: number
  sessions_count: number
  price: number | string
  status?: 'active' | 'inactive'
  created_at?: string
  updated_at?: string
}

export interface PackageListParams {
  search?: string
  status?: 'active' | 'inactive'
  branch_id?: string
  sort_by?: string
  sort_order?: 'asc' | 'desc'
  per_page?: number
  page?: number
}

export interface PackageListResponse {
  status: string
  message: string
  data: Package[]
  meta?: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export const PackageService = {
  async list(params?: PackageListParams): Promise<PackageListResponse> {
    const response = await apiClient.get<PackageListResponse>('/packages', { params })
    return response.data
  },

  async get(id: string): Promise<{ status?: string; message?: string; data?: Package }> {
    const response = await apiClient.get<{ status?: string; message?: string; data?: Package }>(`/packages/${id}`)
    return response.data
  },

  async create(payload: Omit<Package, 'id' | 'created_at' | 'updated_at'>): Promise<{ status?: string; message?: string; data?: Package }> {
    const response = await apiClient.post<{ status?: string; message?: string; data?: Package }>('/packages', payload)
    return response.data
  },

  async update(id: string, payload: Partial<Package>): Promise<{ status?: string; message?: string; data?: Package }> {
    const response = await apiClient.put<{ status?: string; message?: string; data?: Package }>(`/packages/${id}`, payload)
    return response.data
  },

  async delete(id: string): Promise<{ status?: string; message?: string }> {
    const response = await apiClient.delete<{ status?: string; message?: string }>(`/packages/${id}`)
    return response.data
  }
}
