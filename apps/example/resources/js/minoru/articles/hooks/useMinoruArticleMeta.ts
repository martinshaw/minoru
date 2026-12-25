import { useEffect, useState } from 'react'
import type { MinoruArticleMeta } from '../types'

export function useMinoruArticleMeta(slug: string, initial?: MinoruArticleMeta | null) {
  const [meta, setMeta] = useState<MinoruArticleMeta | null>(initial ?? null)
  const [loading, setLoading] = useState(initial === undefined)
  const [missing, setMissing] = useState(initial === null)

  useEffect(() => {
    if (initial !== undefined) {
      setMeta(initial)
      setMissing(initial === null)
      setLoading(false)
      return
    }

    if (typeof window === 'undefined') {
      setLoading(false)
      return
    }

    let cancelled = false
    setLoading(true)

    fetch(`/minoru/articles/${slug}/meta`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(async (response) => {
        if (response.status === 404) {
          return null
        }

        if (!response.ok) {
          throw new Error(`Article meta request failed with ${response.status}`)
        }

        return (await response.json()) as MinoruArticleMeta
      })
      .then((payload) => {
        if (!cancelled) {
          setMeta(payload)
          setMissing(payload === null)
          setLoading(false)
        }
      })
      .catch(() => {
        if (!cancelled) {
          setMeta(null)
          setMissing(true)
          setLoading(false)
        }
      })

    return () => {
      cancelled = true
    }
  }, [slug, initial])

  return { meta, loading, missing }
}
