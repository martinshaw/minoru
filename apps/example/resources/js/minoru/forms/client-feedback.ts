export type ClientFeedbackData = {
  rating: string
  comment: string
  follow_up?: boolean
}

export type ClientFeedbackStored = {
  rating: string
  comment: string
  follow_up: boolean
}

export type ClientFeedbackErrors = Partial<Record<keyof ClientFeedbackData, string>>

export const clientFeedbackForm = {
  slug: 'client-feedback',
  hasFiles: false,
  endpoints: {
    show: '/minoru/forms/client-feedback',
    create: '/minoru/forms/client-feedback/responses',
    response: (id: number) => `/minoru/forms/client-feedback/responses/${id}`,
  },
} as const
