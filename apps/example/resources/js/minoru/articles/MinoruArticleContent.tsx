import { useMinoruArticleContent } from './hooks/useMinoruArticleContent'
import { MinoruArticleStyles } from './theme'
import type { MinoruArticleContent as MinoruArticleContentData } from './types'

type Props = {
  slug: string
  initial?: MinoruArticleContentData | null
  className?: string
}

export function MinoruArticleContent({ slug, initial, className }: Props) {
  const { content, loading, missing } = useMinoruArticleContent(slug, initial)

  if (loading || missing || !content) {
    return null
  }

  return (
    <div className={['minoru-article__content', className].filter(Boolean).join(' ')}>
      <MinoruArticleStyles styles={content.styles} />
      <div dangerouslySetInnerHTML={{ __html: content.html }} />
    </div>
  )
}
