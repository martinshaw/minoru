import { MinoruArticleContent } from './MinoruArticleContent'
import { MinoruArticleMeta } from './MinoruArticleMeta'
import { articleThemeClass } from './theme'
import type { MinoruArticle as MinoruArticleData, MinoruArticleTagRef } from './types'

type Props = {
  slug: string
  initial?: MinoruArticleData | null
  tagHref?: (tag: MinoruArticleTagRef) => string
}

export function MinoruArticle({ slug, initial, tagHref }: Props) {
  const meta = initial
    ? {
        id: initial.id,
        name: initial.name,
        slug: initial.slug,
        published_at: initial.published_at,
        author: initial.author,
        type: initial.type,
        tags: initial.tags,
        seo: initial.seo,
      }
    : undefined

  return (
    <article className={initial ? articleThemeClass(initial) : 'minoru-article'}>
      <MinoruArticleMeta slug={slug} initial={initial === undefined ? undefined : meta ?? null} tagHref={tagHref} />
      <MinoruArticleContent slug={slug} initial={initial === undefined ? undefined : initial?.content ?? null} />
    </article>
  )
}
