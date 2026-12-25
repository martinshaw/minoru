import { Link } from '@inertiajs/react'
import { useMinoruArticleMeta } from './hooks/useMinoruArticleMeta'
import type { MinoruArticleMeta as MinoruArticleMetaData, MinoruArticleTagRef } from './types'

type Props = {
  slug: string
  initial?: MinoruArticleMetaData | null
  tagHref?: (tag: MinoruArticleTagRef) => string
}

function formatArticleDate(value: string): string {
  return new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
  }).format(new Date(value))
}

export function MinoruArticleMeta({ slug, initial, tagHref }: Props) {
  const { meta, loading, missing } = useMinoruArticleMeta(slug, initial)

  if (loading || missing || !meta) {
    return null
  }

  return (
    <header className="minoru-article__meta">
      <h1 className="minoru-article__title">{meta.name}</h1>
      {meta.author ? <p className="minoru-article__author">{meta.author.name}</p> : null}
      {meta.published_at ? <time className="minoru-article__published" dateTime={meta.published_at}>{formatArticleDate(meta.published_at)}</time> : null}
      {meta.tags.length > 0 ? (
        <ul className="minoru-article__tags">
          {meta.tags.map((tag) => (
            <li key={tag.slug} className="minoru-article__tag">
              {tagHref ? <Link className="minoru-article__tag-link" href={tagHref(tag)}>{tag.name}</Link> : tag.name}
            </li>
          ))}
        </ul>
      ) : null}
    </header>
  )
}
