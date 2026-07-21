import { apiClient } from '@/api/client'
import type { components } from '@/api/generated'

type AvailableSlot = components['schemas']['AvailableSlot']

export interface RegisterScheduleSlot {
  schedule_date: string
  start_time: string
  end_time: string
}

export const ScheduleService = {
  async register(coachId: string, schedules: RegisterScheduleSlot[]): Promise<components['schemas']['SuccessResponse']> {
    const response = await apiClient.post<components['schemas']['SuccessResponse']>(
      `/coaches/${coachId}/schedules`,
      { schedules }
    )
    return response.data
  },

  async getAvailableSlots(coachId: string, date: string): Promise<{ status?: string; data?: AvailableSlot[] }> {
    const response = await apiClient.get<{ status?: string; data?: AvailableSlot[] }>(
      `/coaches/${coachId}/available-slots`,
      { params: { date } }
    )
    return response.data
  },

  async delete(coachId: string, slotId: string): Promise<components['schemas']['SuccessResponse']> {
    const response = await apiClient.delete<components['schemas']['SuccessResponse']>(
      `/coaches/${coachId}/schedules/${slotId}`
    )
    return response.data
  },
}
