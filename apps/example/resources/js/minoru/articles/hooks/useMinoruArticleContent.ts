import { useEffect, useState } from 'react'
import type { MinoruArticleContent } from '../types'

export function useMinoruArticleContent(slug: string, initial?: MinoruArticleContent | null) {
  const [content, setContent] = useState<MinoruArticleContent | null>(initial ?? null)
  const [loading, setLoading] = useState(initial === undefined)
  const [missing, setMissing] = useState(initial === null)

  useEffect(() => {
    if (initial !== undefined) {
      setContent(initial)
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

    fetch(`/minoru/articles/${slug}/content`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(async (response) => {
        if (response.status === 404) {
          return null
        }

        if (!response.ok) {
          throw new Error(`Article content request failed with ${response.status}`)
        }

        return (await response.json()) as MinoruArticleContent
      })
      .then((payload) => {
        if (!cancelled) {
          setContent(payload)
          setMissing(payload === null)
          setLoading(false)
        }
      })
      .catch(() => {
        if (!cancelled) {
          setContent(null)
          setMissing(true)
          setLoading(false)
        }
      })

    return () => {
      cancelled = true
    }
  }, [slug, initial])

  return { content, loading, missing }
}
