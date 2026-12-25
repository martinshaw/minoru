export type MinoruArticleAuthor = {
  name: string
}

export type MinoruArticleTypeRef = {
  name: string
  slug: string
}

export type MinoruArticleTagRef = {
  name: string
  slug: string
}

export type MinoruArticleSeo = {
  title: string
  description: string | null
  keywords: string | null
}

export type MinoruArticleMeta = {
  id: number
  name: string
  slug: string
  published_at: string | null
  author: MinoruArticleAuthor | null
  type: MinoruArticleTypeRef | null
  tags: MinoruArticleTagRef[]
  seo: MinoruArticleSeo
}

export type MinoruArticleContent = {
  slug: string
  html: string
  text: string
  styles: string[]
}

export type MinoruArticle = MinoruArticleMeta & {
  content: MinoruArticleContent
}

export type MinoruArticleSetResponse = {
  data: MinoruArticleMeta[]
}

export type MinoruArticleFilters = {
  search?: string
  type?: string
  type_in?: string | string[]
  type_except?: string | string[]
  tag?: string
  tag_in?: string | string[]
  tag_except?: string | string[]
  limit?: number
}
