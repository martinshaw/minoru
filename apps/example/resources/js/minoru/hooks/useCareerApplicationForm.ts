import { useForm } from '@inertiajs/react'
import { minoruRequest } from '../runtime'
import type { CareerApplicationData, CareerApplicationErrors } from '../forms/career-application'

const defaults: CareerApplicationData = {
    name: '',
    email: '',
    role: '',
    note: '',
    cv: null,
}

export function useCareerApplicationForm(initial: Partial<CareerApplicationData> = {}) {
  const form = useForm<CareerApplicationData>({ ...defaults, ...initial })

  return {
    ...form,
    errors: form.errors as CareerApplicationErrors,
    create: (idempotencyKey?: string) =>
      minoruRequest('post', '/minoru/forms/career-application/responses', form.data, {
        hasFiles: true,
        idempotencyKey,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
    update: (id: number) =>
      minoruRequest('patch', `/minoru/forms/career-application/responses/${id}`, form.data, {
        hasFiles: true,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
    destroy: (id: number) =>
      minoruRequest('delete', `/minoru/forms/career-application/responses/${id}`, {}, {
        hasFiles: false,
        clearErrors: form.clearErrors,
      }),
    validate: () =>
      minoruRequest('post', '/minoru/forms/career-application/responses', form.data, {
        hasFiles: true,
        precognitive: true,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
  }
}
