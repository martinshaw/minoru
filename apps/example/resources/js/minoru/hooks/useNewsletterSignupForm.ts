import { useForm } from '@inertiajs/react'
import { minoruRequest } from '../runtime'
import type { NewsletterSignupData, NewsletterSignupErrors } from '../forms/newsletter-signup'

const defaults: NewsletterSignupData = {
    email: '',
    topic: '',
}

export function useNewsletterSignupForm(initial: Partial<NewsletterSignupData> = {}) {
  const form = useForm<NewsletterSignupData>({ ...defaults, ...initial })

  return {
    ...form,
    errors: form.errors as NewsletterSignupErrors,
    create: (idempotencyKey?: string) =>
      minoruRequest('post', '/minoru/forms/newsletter-signup/responses', form.data, {
        hasFiles: false,
        idempotencyKey,
        setError: form.setError,
      }),
    update: (id: number) =>
      minoruRequest('patch', `/minoru/forms/newsletter-signup/responses/${id}`, form.data, {
        hasFiles: false,
        setError: form.setError,
      }),
    destroy: (id: number) =>
      minoruRequest('delete', `/minoru/forms/newsletter-signup/responses/${id}`, {}, { hasFiles: false }),
    validate: () =>
      minoruRequest('post', '/minoru/forms/newsletter-signup/responses', form.data, {
        hasFiles: false,
        precognitive: true,
        setError: form.setError,
      }),
  }
}
