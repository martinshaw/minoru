import { useForm } from '@inertiajs/react'
import { minoruRequest } from '../runtime'
import type { ProjectBriefData, ProjectBriefErrors } from '../forms/project-brief'

const defaults: ProjectBriefData = {
    name: '',
    email: '',
    engagement: '',
    budget: '',
    team_size: null,
    start_date: '',
    summary: '',
    brief: null,
}

export function useProjectBriefForm(initial: Partial<ProjectBriefData> = {}) {
  const form = useForm<ProjectBriefData>({ ...defaults, ...initial })

  return {
    ...form,
    errors: form.errors as ProjectBriefErrors,
    create: (idempotencyKey?: string) =>
      minoruRequest('post', '/minoru/forms/project-brief/responses', form.data, {
        hasFiles: true,
        idempotencyKey,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
    update: (id: number) =>
      minoruRequest('patch', `/minoru/forms/project-brief/responses/${id}`, form.data, {
        hasFiles: true,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
    destroy: (id: number) =>
      minoruRequest('delete', `/minoru/forms/project-brief/responses/${id}`, {}, {
        hasFiles: false,
        clearErrors: form.clearErrors,
      }),
    validate: () =>
      minoruRequest('post', '/minoru/forms/project-brief/responses', form.data, {
        hasFiles: true,
        precognitive: true,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
  }
}
