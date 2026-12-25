type RequestOptions = {
  hasFiles: boolean
  idempotencyKey?: string
  precognitive?: boolean
  setError?: (field: string, message: string) => void
  clearErrors?: () => void
}

export type MinoruStoredFile = {
  disk: string
  path: string
  original_name: string
  mime: string | null
  size: number
}

function csrfToken(): string {
  const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/)
  return match ? decodeURIComponent(match[1]) : ''
}

export async function minoruRequest(
  method: 'post' | 'patch' | 'delete',
  url: string,
  data: Record<string, unknown>,
  options: RequestOptions,
) {
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-XSRF-TOKEN': csrfToken(),
  }

  if (options.precognitive) {
    headers.Precognition = 'true'
  }

  if (options.idempotencyKey) {
    headers['Idempotency-Key'] = options.idempotencyKey
  }

  let body: BodyInit | undefined
  if (method !== 'delete') {
    if (options.hasFiles) {
      const formData = new FormData()
      Object.entries(data).forEach(([key, value]) => {
        if (value instanceof File) {
          formData.append(key, value)
        } else if (Array.isArray(value)) {
          value.forEach((item) => formData.append(`${key}[]`, item instanceof File ? item : String(item)))
        } else if (typeof value === 'boolean') {
          formData.append(key, value ? '1' : '0')
        } else if (value !== null && value !== undefined) {
          formData.append(key, String(value))
        }
      })
      body = formData
    } else {
      headers['Content-Type'] = 'application/json'
      body = JSON.stringify(data)
    }
  }

  const response = await fetch(url, {
    method: method.toUpperCase(),
    headers,
    body,
    credentials: 'same-origin',
  })

  if (response.status === 422) {
    const payload = await response.json()
    const errors = payload.errors ?? {}
    options.clearErrors?.()
    Object.entries(errors).forEach(([field, messages]) => {
      const message = Array.isArray(messages) ? String(messages[0]) : String(messages)
      options.setError?.(field, message)
    })
    return { ok: false, status: 422, errors }
  }

  if (!response.ok) {
    throw new Error(`Minoru request failed with ${response.status}`)
  }

  options.clearErrors?.()

  if (response.status === 204 || options.precognitive) {
    return { ok: true, status: response.status, data: null }
  }

  return { ok: true, status: response.status, data: await response.json() }
}
