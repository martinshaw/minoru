<?php

namespace Minoru\Laravel\Support;

use Illuminate\Support\Facades\File;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Models\ArticleType;

class ArticleScaffolder
{
    public function scaffoldFrontend(bool $overwriteHelpers = false): void
    {
        $output = ArticleTheme::outputPath();
        File::ensureDirectoryExists($output.'/articles/hooks');
        File::ensureDirectoryExists($output.'/themes');

        $this->write($output.'/themes/base.css', File::get(ArticleTheme::baseStylesheet()), true);
        $this->write($output.'/themes/articles.css', $this->appTheme(), false);

        foreach ($this->frontendFiles() as $relative => $contents) {
            $this->write($output.'/'.$relative, $contents, $overwriteHelpers || ! File::exists($output.'/'.$relative));
        }
    }

    public function scaffoldTypeTheme(ArticleType $type): string
    {
        $this->scaffoldFrontend();

        $relative = filled($type->theming_file) ? $type->theming_file : 'themes/'.$type->slug.'.css';
        $absolute = ArticleTheme::outputPath().'/'.$relative;
        $this->write($absolute, $this->scopedTheme('.minoru-article--type-'.$type->slug), false);

        if ($type->theming_file !== $relative) {
            $type->forceFill(['theming_file' => $relative])->save();
        }

        return $relative;
    }

    public function scaffoldArticleTheme(Article $article): string
    {
        $this->scaffoldFrontend();
        $article->loadMissing('type');

        $typeSlug = $article->type?->slug ?? 'article';
        $relative = 'themes/'.$typeSlug.'/'.$article->slug.'.css';
        $absolute = ArticleTheme::outputPath().'/'.$relative;
        File::ensureDirectoryExists(dirname($absolute));
        $this->write($absolute, $this->scopedTheme('.minoru-article--'.$article->slug), false);

        if ($article->theming_file !== $relative) {
            $article->forceFill(['theming_file' => $relative])->save();
        }

        return $relative;
    }

    public function frontendExists(): bool
    {
        return File::isDirectory(ArticleTheme::outputPath().'/articles');
    }

    protected function write(string $path, string $contents, bool $overwrite): void
    {
        File::ensureDirectoryExists(dirname($path));

        if ($overwrite || ! File::exists($path)) {
            File::put($path, $contents);
        }
    }

    protected function appTheme(): string
    {
        return <<<'CSS'
/* App-level article theme. Edit freely; Minoru will not overwrite this file. */
.minoru-article {
}

CSS;
    }

    protected function scopedTheme(string $selector): string
    {
        return <<<CSS
/* Theme stub. Edit freely; Minoru will not overwrite this file. */
{$selector} {
}

CSS;
    }

    /**
     * @return array<string, string>
     */
    protected function frontendFiles(): array
    {
        return [
            'articles/types.ts' => $this->types(),
            'articles/theme.tsx' => $this->theme(),
            'articles/hooks/useMinoruArticleSet.ts' => $this->setHook(),
            'articles/hooks/useMinoruArticle.ts' => $this->articleHook(),
            'articles/hooks/useMinoruArticleMeta.ts' => $this->metaHook(),
            'articles/hooks/useMinoruArticleContent.ts' => $this->contentHook(),
            'articles/MinoruArticleSet.tsx' => $this->setComponent(),
            'articles/MinoruArticleMeta.tsx' => $this->metaComponent(),
            'articles/MinoruArticleContent.tsx' => $this->contentComponent(),
            'articles/MinoruArticle.tsx' => $this->articleComponent(),
            'articles/index.ts' => $this->index(),
        ];
    }

    protected function types(): string
    {
        return <<<'TS'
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

TS;
    }

    protected function theme(): string
    {
        return <<<'TSX'
export function MinoruArticleStyles({ styles }: { styles: string[] }) {
  return (
    <>
      {styles.map((css, index) => (
        <style key={index} data-minoru-article-theme={index}>
          {css}
        </style>
      ))}
    </>
  )
}

export function articleThemeClass(article: { slug: string; type: { slug: string } | null }): string {
  return ['minoru-article', article.type ? `minoru-article--type-${article.type.slug}` : '', `minoru-article--${article.slug}`]
    .filter(Boolean)
    .join(' ')
}

TSX;
    }

    protected function setHook(): string
    {
        return <<<'TS'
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

TS;
    }

    protected function articleHook(): string
    {
        return <<<'TS'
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

TS;
    }

    protected function metaHook(): string
    {
        return <<<'TS'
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

TS;
    }

    protected function contentHook(): string
    {
        return <<<'TS'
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

TS;
    }

    protected function setComponent(): string
    {
        return <<<'TSX'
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

TSX;
    }

    protected function metaComponent(): string
    {
        return <<<'TSX'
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

TSX;
    }

    protected function contentComponent(): string
    {
        return <<<'TSX'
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

TSX;
    }

    protected function articleComponent(): string
    {
        return <<<'TSX'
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

TSX;
    }

    protected function index(): string
    {
        return <<<'TS'
export * from './types'
export { MinoruArticle } from './MinoruArticle'
export { MinoruArticleContent } from './MinoruArticleContent'
export { MinoruArticleMeta } from './MinoruArticleMeta'
export { MinoruArticleSet } from './MinoruArticleSet'
export { useMinoruArticle } from './hooks/useMinoruArticle'
export { useMinoruArticleContent } from './hooks/useMinoruArticleContent'
export { useMinoruArticleMeta } from './hooks/useMinoruArticleMeta'
export { useMinoruArticleSet } from './hooks/useMinoruArticleSet'

TS;
    }
}
