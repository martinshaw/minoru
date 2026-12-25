import type { ReactNode } from 'react'
import { Link } from '@inertiajs/react'
import { useMinoruArticleSet } from './hooks/useMinoruArticleSet'
import type { MinoruArticleFilters, MinoruArticleMeta } from './types'

type Props = MinoruArticleFilters & {
  initial?: MinoruArticleMeta[]
  hrefFor?: (article: MinoruArticleMeta) => string
  children?: (article: MinoruArticleMeta) => ReactNode
}

export function MinoruArticleSet({ initial, hrefFor, children, ...filters }: Props) {
  const { articles, loading } = useMinoruArticleSet(filters, initial)

  if (loading) {
    return <div className="minoru-article-set" data-loading="true" />
  }

  return (
    <div className="minoru-article-set">
      {articles.map((article) => (
        <div key={article.id} className="minoru-article-set__item">
          {children ? children(article) : (
            <article>
              <h2 className="minoru-article-set__title">
                {hrefFor ? <Link className="minoru-article-set__link" href={hrefFor(article)}>{article.name}</Link> : article.name}
              </h2>
              {article.seo.description ? <p className="minoru-article-set__description">{article.seo.description}</p> : null}
            </article>
          )}
        </div>
      ))}
    </div>
  )
}
