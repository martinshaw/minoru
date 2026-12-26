export type NewsletterSignupData = {
  email: string
  topic: string
}

export type NewsletterSignupStored = {
  email: string
  topic: string
}

export type NewsletterSignupErrors = Partial<Record<keyof NewsletterSignupData, string>>

export const newsletterSignupForm = {
  slug: 'newsletter-signup',
  hasFiles: false,
  endpoints: {
    show: '/minoru/forms/newsletter-signup',
    create: '/minoru/forms/newsletter-signup/responses',
    response: (id: number) => `/minoru/forms/newsletter-signup/responses/${id}`,
  },
} as const
