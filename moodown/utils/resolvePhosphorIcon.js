import {
  PhAppWindow,
  PhArticle,
  PhBookOpenText,
  PhBooks,
  PhCode,
  PhFile,
  PhGameController,
  PhHouse,
  PhImage,
  PhImages,
  PhLink,
  PhMusicNotes,
  PhNewspaper,
  PhPackage,
  PhPaintBrush,
  PhPlay,
  PhPuzzlePiece,
  PhQuestion,
  PhSquaresFour,
  PhStorefront,
  PhTextAlignLeft,
  PhTextT,
  PhToolbox,
  PhUsersThree,
  PhVideo
} from '@phosphor-icons/vue'

// 后台导航只允许解析已注册图标，避免 `import *` 将整套图标库打入首屏主包。
const PhosphorIcons = Object.freeze({
  PhAppWindow,
  PhArticle,
  PhBookOpenText,
  PhBooks,
  PhCode,
  PhFile,
  PhGameController,
  PhHouse,
  PhImage,
  PhImages,
  PhLink,
  PhMusicNotes,
  PhNewspaper,
  PhPackage,
  PhPaintBrush,
  PhPlay,
  PhPuzzlePiece,
  PhQuestion,
  PhSquaresFour,
  PhStorefront,
  PhTextAlignLeft,
  PhTextT,
  PhToolbox,
  PhUsersThree,
  PhVideo
})

const semanticMap = Object.freeze({
  home: 'PhHouse',
  house: 'PhHouse',
  game: 'PhGameController',
  games: 'PhGameController',
  book: 'PhBookOpenText',
  novel: 'PhBookOpenText',
  novels: 'PhBookOpenText',
  comic: 'PhNewspaper',
  comics: 'PhNewspaper',
  anime: 'PhPlay',
  code: 'PhCode',
  image: 'PhImage',
  wallpaper: 'PhImage',
  wallpapers: 'PhImage',
  app: 'PhAppWindow',
  article: 'PhArticle',
  articles: 'PhArticle',
  forum: 'PhUsersThree',
  video: 'PhVideo',
  music: 'PhMusicNotes',
  template: 'PhSquaresFour',
  plugin: 'PhPuzzlePiece',
  material: 'PhPaintBrush',
  font: 'PhTextT',
  tool: 'PhToolbox',
  shop: 'PhStorefront',
  resource: 'PhPackage',
  reading: 'PhBooks',
  file: 'PhFile',
  help: 'PhQuestion',
  notice: 'PhQuestion',
  notices: 'PhQuestion',
  text: 'PhTextAlignLeft',
  link: 'PhLink'
})

const legacyMap = Object.freeze({
  'mdi-gamepad-variant-outline': 'PhGameController',
  'mdi-book-open-page-variant-outline': 'PhBookOpenText',
  'mdi-bookshelf': 'PhBooks',
  'mdi-newspaper-variant-outline': 'PhNewspaper',
  'mdi-play-circle-outline': 'PhPlay',
  'mdi-code-tags': 'PhCode',
  'mdi-image-outline': 'PhImage',
  'mdi-image-multiple-outline': 'PhImages',
  'mdi-forum-outline': 'PhUsersThree',
  'mdi-folder-outline': 'PhFile',
  'mdi-home-outline': 'PhHouse',
  'mdi-link-variant': 'PhLink'
})

export function normalizePhosphorIconName(name = '') {
  const raw = String(name || '').trim()
  if (!raw) return 'PhSquaresFour'
  if (legacyMap[raw]) return legacyMap[raw]
  if (semanticMap[raw]) return semanticMap[raw]
  if (semanticMap[raw.toLowerCase()]) return semanticMap[raw.toLowerCase()]
  if (PhosphorIcons[raw]) return raw
  // 兼容 house / House → PhHouse
  const withPrefix = raw.startsWith('Ph') ? raw : `Ph${raw.charAt(0).toUpperCase()}${raw.slice(1)}`
  if (PhosphorIcons[withPrefix]) return withPrefix
  return 'PhSquaresFour'
}

export function resolvePhosphorIcon(name = '', fallback = 'PhSquaresFour') {
  const key = normalizePhosphorIconName(name)
  return PhosphorIcons[key] || PhosphorIcons[fallback] || PhosphorIcons.PhSquaresFour
}
