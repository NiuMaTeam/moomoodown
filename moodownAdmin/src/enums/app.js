export const SystemTheme = Object.freeze({
  LIGHT: 'light',
  DARK: 'dark',
  SYSTEM: 'system',
})

export const ContainerWidth = Object.freeze({
  FULL: '100%',
  BOXED: '1440px',
})

/** 表格行密度：宽松 / 标准 / 紧凑（对应 Vuetify density） */
export const TableDensity = Object.freeze({
  COMFORTABLE: 'comfortable',
  DEFAULT: 'default',
  COMPACT: 'compact',
})

export const TABLE_DENSITY_OPTIONS = Object.freeze([
  { value: TableDensity.COMFORTABLE, title: '宽松', description: '行高更高，阅读更舒适', icon: 'mdi-arrow-expand-vertical' },
  { value: TableDensity.DEFAULT, title: '标准', description: '默认行高，平衡信息密度', icon: 'mdi-format-line-spacing' },
  { value: TableDensity.COMPACT, title: '紧凑', description: '行高更矮，一屏显示更多', icon: 'mdi-arrow-collapse-vertical' },
])
