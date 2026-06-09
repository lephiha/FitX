import { apiClient } from '@/api/client'
import type { components } from '@/api/generated'

type Branch = components['schemas']['Branch']
type StoreBranchRequest = components['schemas']['StoreBranchRequest']
type UpdateBranchRequest = components['schemas']['UpdateBranchRequest']
type BranchListResponse = components['schemas']['BranchListResponse']

export interface BranchListParams {
  search?: string
  status?: 'active' | 'inactive' | 'suspended'
  sort_by?: string
  sort_order?: 'asc' | 'desc'
  per_page?: number
  page?: number
}

export const BranchService = {
  async list(params?: BranchListParams): Promise<BranchListResponse> {
    const response = await apiClient.get<BranchListResponse>('/branches', { params })
    return response.data
  },

  async get(id: string): Promise<{ status?: string; message?: string; data?: Branch }> {
    const response = await apiClient.get<{ status?: string; message?: string; data?: Branch }>(`/branches/${id}`)
    return response.data
  },

  async create(payload: StoreBranchRequest): Promise<{ status?: string; message?: string; data?: Branch }> {
    const response = await apiClient.post<{ status?: string; message?: string; data?: Branch }>('/branches', payload)
    return response.data
  },

  async update(id: string, payload: UpdateBranchRequest): Promise<{ status?: string; message?: string; data?: Branch }> {
    const response = await apiClient.put<{ status?: string; message?: string; data?: Branch }>(`/branches/${id}`, payload)
    return response.data
  },

  async delete(id: string): Promise<components['schemas']['SuccessResponse']> {
    const response = await apiClient.delete<components['schemas']['SuccessResponse']>(`/branches/${id}`)
    return response.data
  },
}
