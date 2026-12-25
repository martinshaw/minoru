import type { MinoruStoredFile } from '../runtime'

export type CareerApplicationData = {
  name: string
  email: string
  role: string
  note: string
  cv: File | null
}

export type CareerApplicationStored = {
  name: string
  email: string
  role: string
  note: string
  cv: MinoruStoredFile | null
}

export type CareerApplicationErrors = Partial<Record<keyof CareerApplicationData, string>>

export const careerApplicationForm = {
  name: 'career-application',
  hasFiles: true,
  endpoints: {
    show: '/minoru/forms/career-application',
    create: '/minoru/forms/career-application/responses',
    response: (id: number) => `/minoru/forms/career-application/responses/${id}`,
  },
} as const
