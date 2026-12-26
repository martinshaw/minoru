import type { MinoruStoredFile } from '../runtime'

export type ProjectBriefData = {
  name: string
  email: string
  engagement: string
  budget: string
  team_size?: number | null
  start_date?: string
  summary: string
  brief?: File | null
}

export type ProjectBriefStored = {
  name: string
  email: string
  engagement: string
  budget: string
  team_size: number | null
  start_date: string
  summary: string
  brief: MinoruStoredFile | null
}

export type ProjectBriefErrors = Partial<Record<keyof ProjectBriefData, string>>

export const projectBriefForm = {
  slug: 'project-brief',
  hasFiles: true,
  endpoints: {
    show: '/minoru/forms/project-brief',
    create: '/minoru/forms/project-brief/responses',
    response: (id: number) => `/minoru/forms/project-brief/responses/${id}`,
  },
} as const
