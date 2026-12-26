export type StudioContactData = {
  name: string
  email: string
  topic: string
  message: string
  subscribe?: boolean
}

export type StudioContactStored = {
  name: string
  email: string
  topic: string
  message: string
  subscribe: boolean
}

export type StudioContactErrors = Partial<Record<keyof StudioContactData, string>>

export const studioContactForm = {
  slug: 'studio-contact',
  hasFiles: false,
  endpoints: {
    show: '/minoru/forms/studio-contact',
    create: '/minoru/forms/studio-contact/responses',
    response: (id: number) => `/minoru/forms/studio-contact/responses/${id}`,
  },
} as const
