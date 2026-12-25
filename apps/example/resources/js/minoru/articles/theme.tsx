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
