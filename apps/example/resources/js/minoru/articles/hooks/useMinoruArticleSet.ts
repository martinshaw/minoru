import { useEffect, useState } from 'react'
import type { MinoruArticleFilters, MinoruArticleMeta, MinoruArticleSetResponse } from '../types'

function query(filters: MinoruArticleFilters): string {
  const params = new URLSearchParams()

  Object.entries(filters).forEach(([key, value]) => {
    if (value === undefined || value === '') {
      return
    }

    params.set(key, Array.isArray(value) ? value.join(',') : String(value))
  })

  const encoded = params.toString()

  return encoded === '' ? '/minoru/articles' : `/minoru/articles?${encoded}`
}

export function useMinoruArticleSet(filters: MinoruArticleFilters = {}, initial?: MinoruArticleMeta[]) {
  const [articles, setArticles] = useState<MinoruArticleMeta[]>(initial ?? [])
  const [loading, setLoading] = useState(initial === undefined)
  const filterKey = JSON.stringify(filters)

  useEffect(() => {
    if (initial !== undefined) {
      setArticles(initial)
      setLoading(false)
      return
    }

    if (typeof window === 'undefined') {
      setLoading(false)
      return
    }

    let cancelled = false
    setLoading(true)

    fetch(query(filters), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(async (response) => {
        if (!response.ok) {
          throw new Error(`Article set request failed with ${response.status}`)
        }

        return (await response.json()) as MinoruArticleSetResponse
      })
      .then((payload) => {
        if (!cancelled) {
          setArticles(payload.data)
          setLoading(false)
        }
      })
      .catch(() => {
        if (!cancelled) {
          setArticles([])
          setLoading(false)
        }
      })

    return () => {
      cancelled = true
    }
  }, [filterKey, initial])

  return { articles, loading }
}
