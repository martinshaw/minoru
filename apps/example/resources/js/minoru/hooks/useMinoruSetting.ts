import { useEffect, useState } from 'react'

export type MinoruSetting = {
  slug: string
  name: string
  singularName: string
  pluralName: string
  type: string
  description: string
  value: unknown
}

export function useMinoruSetting(slug: 'site-tagline', initial?: MinoruSetting | null) {
  const [setting, setSetting] = useState<MinoruSetting | null>(initial ?? null)
  const [missing, setMissing] = useState(false)

  useEffect(() => {
    if (initial) {
      return
    }

    let cancelled = false

    fetch(`/minoru/settings/${slug}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(async (response) => {
        if (!response.ok) {
          if (!cancelled) {
            setMissing(true)
            setSetting(null)
          }
          return
        }

        const payload = await response.json() as MinoruSetting
        if (!cancelled) {
          setSetting(payload)
          setMissing(false)
        }
      })

    return () => {
      cancelled = true
    }
  }, [slug, initial])

  return { setting, missing }
}
