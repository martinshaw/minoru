import { useForm } from '@inertiajs/react'
import { minoruRequest } from '../runtime'
import type { StudioContactData, StudioContactErrors } from '../forms/studio-contact'

const defaults: StudioContactData = {
    name: '',
    email: '',
    topic: '',
    message: '',
    subscribe: false,
}

export function useStudioContactForm(initial: Partial<StudioContactData> = {}) {
  const form = useForm<StudioContactData>({ ...defaults, ...initial })

  return {
    ...form,
    errors: form.errors as StudioContactErrors,
    create: (idempotencyKey?: string) =>
      minoruRequest('post', '/minoru/forms/studio-contact/responses', form.data, {
        hasFiles: false,
        idempotencyKey,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
    update: (id: number) =>
      minoruRequest('patch', `/minoru/forms/studio-contact/responses/${id}`, form.data, {
        hasFiles: false,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
    destroy: (id: number) =>
      minoruRequest('delete', `/minoru/forms/studio-contact/responses/${id}`, {}, {
        hasFiles: false,
        clearErrors: form.clearErrors,
      }),
    validate: () =>
      minoruRequest('post', '/minoru/forms/studio-contact/responses', form.data, {
        hasFiles: false,
        precognitive: true,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
  }
}
