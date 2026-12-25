import { useEffect, useState } from 'react'
import type { MinoruArticle } from '../types'

export function useMinoruArticle(slug: string, initial?: MinoruArticle | null) {
  const [article, setArticle] = useState<MinoruArticle | null>(initial ?? null)
  const [loading, setLoading] = useState(initial === undefined)
  const [missing, setMissing] = useState(initial === null)

  useEffect(() => {
    if (initial !== undefined) {
      setArticle(initial)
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

    fetch(`/minoru/articles/${slug}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(async (response) => {
        if (response.status === 404) {
          return null
        }

        if (!response.ok) {
          throw new Error(`Article request failed with ${response.status}`)
        }

        return (await response.json()) as MinoruArticle
      })
      .then((payload) => {
        if (!cancelled) {
          setArticle(payload)
          setMissing(payload === null)
          setLoading(false)
        }
      })
      .catch(() => {
        if (!cancelled) {
          setArticle(null)
          setMissing(true)
          setLoading(false)
        }
      })

    return () => {
      cancelled = true
    }
  }, [slug, initial])

  return { article, loading, missing }
}
