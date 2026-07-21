import { apiClient } from '@/api/client'
import type { Member } from '@/services/member.service'
import type { User } from '@/services/membership.service'

export interface Booking {
  id?: string
  member_id: string
  coach_id: string
  coach_schedule_id: string
  membership_id: string
  booking_date: string
  status?: 'pending' | 'confirmed' | 'checked_in' | 'completed' | 'cancelled' | 'no_show'
  notes?: string | null
  confirmed_at?: string | null
  checked_in_at?: string | null
  completed_at?: string | null
  cancelled_at?: string | null
  coach_snapshot?: {
    id: string
    name: string
    email: string
    phone?: string | null
    employee_code?: string | null
  } | null
  member_snapshot?: {
    id: string
    member_code: string
    full_name: string
    phone: string
    email: string
  } | null
  membership_snapshot?: {
    id: string
    contract_number: string
    plan_name?: string | null
    price_paid?: number | string | null
    remaining_sessions?: number | null
    start_date?: string | null
    end_date?: string | null
  } | null
  member?: Member
  coach?: User
  schedule?: {
    id: string
    schedule_date: string
    start_time: string
    end_time: string
  }
  membership?: any
  created_at?: string
  updated_at?: string
}

export interface BookingListParams {
  search?: string
  status?: string
  branch_id?: string
  member_id?: string
  coach_id?: string
  date?: string
  sort_by?: string
  sort_order?: 'asc' | 'desc'
  per_page?: number
  page?: number
}

export interface BookingListResponse {
  status: string
  message: string
  data: Booking[]
  meta?: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface BookingDetailResponse {
  status: string
  message: string
  data: Booking
}

export const BookingService = {
  async list(params?: BookingListParams): Promise<BookingListResponse> {
    const response = await apiClient.get<BookingListResponse>('/bookings', { params })
    return response.data
  },

  async get(id: string): Promise<BookingDetailResponse> {
    const response = await apiClient.get<BookingDetailResponse>(`/bookings/${id}`)
    return response.data
  },

  async create(payload: { member_id: string; coach_id: string; coach_schedule_id: string; notes?: string }): Promise<BookingDetailResponse> {
    const response = await apiClient.post<BookingDetailResponse>('/bookings', payload)
    return response.data
  },

  async update(id: string, payload: { notes?: string }): Promise<BookingDetailResponse> {
    const response = await apiClient.put<BookingDetailResponse>(`/bookings/${id}`, payload)
    return response.data
  },

  async delete(id: string): Promise<{ status: string; message: string }> {
    const response = await apiClient.delete<{ status: string; message: string }>(`/bookings/${id}`)
    return response.data
  },

  async confirm(id: string): Promise<BookingDetailResponse> {
    const response = await apiClient.patch<BookingDetailResponse>(`/bookings/${id}/confirm`)
    return response.data
  },

  async checkin(id: string): Promise<BookingDetailResponse> {
    const response = await apiClient.patch<BookingDetailResponse>(`/bookings/${id}/checkin`)
    return response.data
  },

  async complete(id: string): Promise<BookingDetailResponse> {
    const response = await apiClient.patch<BookingDetailResponse>(`/bookings/${id}/complete`)
    return response.data
  },

  async cancel(id: string): Promise<BookingDetailResponse> {
    const response = await apiClient.patch<BookingDetailResponse>(`/bookings/${id}/cancel`)
    return response.data
  },

  async noShow(id: string): Promise<BookingDetailResponse> {
    const response = await apiClient.patch<BookingDetailResponse>(`/bookings/${id}/no-show`)
    return response.data
  }
}
