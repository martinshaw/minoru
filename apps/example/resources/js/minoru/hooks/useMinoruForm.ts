import { useForm } from '@inertiajs/react'
import { minoruRequest } from '../runtime'
import type { CareerApplicationData, CareerApplicationErrors } from '../forms/career-application'
import type { ClientFeedbackData, ClientFeedbackErrors } from '../forms/client-feedback'
import type { NewsletterSignupData, NewsletterSignupErrors } from '../forms/newsletter-signup'
import type { ProjectBriefData, ProjectBriefErrors } from '../forms/project-brief'
import type { StudioContactData, StudioContactErrors } from '../forms/studio-contact'

export type MinoruFormData = {
  'career-application': CareerApplicationData
  'client-feedback': ClientFeedbackData
  'newsletter-signup': NewsletterSignupData
  'project-brief': ProjectBriefData
  'studio-contact': StudioContactData
}

export type MinoruFormErrors = {
  'career-application': CareerApplicationErrors
  'client-feedback': ClientFeedbackErrors
  'newsletter-signup': NewsletterSignupErrors
  'project-brief': ProjectBriefErrors
  'studio-contact': StudioContactErrors
}

export type MinoruFormSlug = keyof MinoruFormData

type MinoruFormHook<Data, Errors> = {
  data: Data
  errors: Errors
  setData: {
    (key: keyof Data & string, value: Data[keyof Data]): void
    (data: Partial<Data>): void
  }
  reset: () => void
  clearErrors: () => void
  setError: (field: string, message: string) => void
  create: (idempotencyKey?: string) => ReturnType<typeof minoruRequest>
  update: (id: number) => ReturnType<typeof minoruRequest>
  destroy: (id: number) => ReturnType<typeof minoruRequest>
  validate: () => ReturnType<typeof minoruRequest>
}

function bindForm<Data>(slug: string, form: { data: Data, errors: unknown, setData: unknown, reset: () => void, clearErrors: () => void, setError: (field: string, message: string) => void }, files: boolean): MinoruFormHook<Data, Partial<Record<keyof Data & string, string>>> {
  return {
    data: form.data,
    errors: form.errors as Partial<Record<keyof Data & string, string>>,
    setData: form.setData as MinoruFormHook<Data, unknown>['setData'],
    reset: form.reset,
    clearErrors: form.clearErrors,
    setError: form.setError,
    create: (idempotencyKey?: string) =>
      minoruRequest('post', `/minoru/forms/${slug}/responses`, form.data as Record<string, unknown>, {
        hasFiles: files,
        idempotencyKey,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
    update: (id: number) =>
      minoruRequest('patch', `/minoru/forms/${slug}/responses/${id}`, form.data as Record<string, unknown>, {
        hasFiles: files,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
    destroy: (id: number) =>
      minoruRequest('delete', `/minoru/forms/${slug}/responses/${id}`, {}, {
        hasFiles: false,
        clearErrors: form.clearErrors,
      }),
    validate: () =>
      minoruRequest('post', `/minoru/forms/${slug}/responses`, form.data as Record<string, unknown>, {
        hasFiles: files,
        precognitive: true,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
  }
}

export function useMinoruForm(slug: 'career-application', initial?: Partial<CareerApplicationData>): MinoruFormHook<CareerApplicationData, CareerApplicationErrors>
export function useMinoruForm(slug: 'client-feedback', initial?: Partial<ClientFeedbackData>): MinoruFormHook<ClientFeedbackData, ClientFeedbackErrors>
export function useMinoruForm(slug: 'newsletter-signup', initial?: Partial<NewsletterSignupData>): MinoruFormHook<NewsletterSignupData, NewsletterSignupErrors>
export function useMinoruForm(slug: 'project-brief', initial?: Partial<ProjectBriefData>): MinoruFormHook<ProjectBriefData, ProjectBriefErrors>
export function useMinoruForm(slug: 'studio-contact', initial?: Partial<StudioContactData>): MinoruFormHook<StudioContactData, StudioContactErrors>

export function useMinoruForm<Slug extends MinoruFormSlug>(slug: Slug, initial: Partial<MinoruFormData[Slug]> = {}): MinoruFormHook<MinoruFormData[Slug], MinoruFormErrors[Slug]> {
  if (slug === 'career-application') {
    return bindForm('career-application', useForm<CareerApplicationData>({
      name: '',
      email: '',
      role: '',
      note: '',
      cv: null,
      ...(initial as Partial<CareerApplicationData>),
    }), true) as unknown as MinoruFormHook<MinoruFormData[Slug], MinoruFormErrors[Slug]>
  }

  if (slug === 'client-feedback') {
    return bindForm('client-feedback', useForm<ClientFeedbackData>({
      rating: '',
      comment: '',
      follow_up: false,
      ...(initial as Partial<ClientFeedbackData>),
    }), false) as unknown as MinoruFormHook<MinoruFormData[Slug], MinoruFormErrors[Slug]>
  }

  if (slug === 'newsletter-signup') {
    return bindForm('newsletter-signup', useForm<NewsletterSignupData>({
      email: '',
      topic: '',
      ...(initial as Partial<NewsletterSignupData>),
    }), false) as unknown as MinoruFormHook<MinoruFormData[Slug], MinoruFormErrors[Slug]>
  }

  if (slug === 'project-brief') {
    return bindForm('project-brief', useForm<ProjectBriefData>({
      name: '',
      email: '',
      engagement: '',
      budget: '',
      team_size: null,
      start_date: '',
      summary: '',
      brief: null,
      ...(initial as Partial<ProjectBriefData>),
    }), true) as unknown as MinoruFormHook<MinoruFormData[Slug], MinoruFormErrors[Slug]>
  }

  if (slug === 'studio-contact') {
    return bindForm('studio-contact', useForm<StudioContactData>({
      name: '',
      email: '',
      topic: '',
      message: '',
      subscribe: false,
      ...(initial as Partial<StudioContactData>),
    }), false) as unknown as MinoruFormHook<MinoruFormData[Slug], MinoruFormErrors[Slug]>
  }

  throw new Error(`Unknown Minoru form: ${slug}`)
}
