import { useForm } from '@inertiajs/react'
import { minoruRequest } from '../runtime'
import type { ClientFeedbackData, ClientFeedbackErrors } from '../forms/client-feedback'

const defaults: ClientFeedbackData = {
    rating: '',
    comment: '',
    follow_up: false,
}

export function useClientFeedbackForm(initial: Partial<ClientFeedbackData> = {}) {
  const form = useForm<ClientFeedbackData>({ ...defaults, ...initial })

  return {
    ...form,
    errors: form.errors as ClientFeedbackErrors,
    create: (idempotencyKey?: string) =>
      minoruRequest('post', '/minoru/forms/client-feedback/responses', form.data, {
        hasFiles: false,
        idempotencyKey,
        setError: form.setError,
      }),
    update: (id: number) =>
      minoruRequest('patch', `/minoru/forms/client-feedback/responses/${id}`, form.data, {
        hasFiles: false,
        setError: form.setError,
      }),
    destroy: (id: number) =>
      minoruRequest('delete', `/minoru/forms/client-feedback/responses/${id}`, {}, { hasFiles: false }),
    validate: () =>
      minoruRequest('post', '/minoru/forms/client-feedback/responses', form.data, {
        hasFiles: false,
        precognitive: true,
        setError: form.setError,
      }),
  }
}
