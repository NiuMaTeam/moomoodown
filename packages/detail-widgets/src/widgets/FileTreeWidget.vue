<script setup>
import { computed, ref } from 'vue'
import { PhCaretDown, PhFile, PhFileCode, PhFolder, PhFolderOpen, PhPackage } from '@phosphor-icons/vue'
import { VCard, VChip, VDivider } from 'vuetify/components'

const props = defineProps({
  title: { type: String, default: '资源文件目录' },
  files: { type: Array, default: () => [] },
  fileCount: { type: Number, default: 0 },
  dirCount: { type: Number, default: 0 },
  /** 无数据时是否仍展示示意目录（后台画布用） */
  showEmptyPreview: { type: Boolean, default: false },
})

const previewFiles = [
  {
    name: 'moodown-resource',
    type: 'folder',
    children: [
      {
        name: 'src',
        type: 'folder',
        children: [
          { name: 'main.js', type: 'code' },
          { name: 'App.vue', type: 'code' },
        ],
      },
      { name: 'public', type: 'folder', children: [{ name: 'favicon.ico', type: 'file' }] },
      { name: 'package.json', type: 'code' },
      { name: 'README.md', type: 'file' },
    ],
  },
]

const resolvedFiles = computed(() => {
  if (props.files?.length) return props.files
  return props.showEmptyPreview ? previewFiles : []
})

const openPaths = ref(new Set(['0']))

const summaryText = computed(() => {
  if (!props.files?.length && props.showEmptyPreview) {
    return '示意目录 · 共 6 个文件 · 3 个文件夹'
  }
  const files = Number(props.fileCount || 0)
  const dirs = Number(props.dirCount || 0)
  if (!files && !dirs && !resolvedFiles.value.length) return '暂无目录数据'
  return `共 ${files} 个文件 · ${dirs} 个文件夹`
})

const isFolder = (node) => node?.type === 'folder' || Boolean(node?.children?.length)

const flatRows = computed(() => {
  const rows = []
  const walk = (nodes, parentPath, depth) => {
    ;(nodes || []).forEach((node, index) => {
      const path = parentPath === '' ? String(index) : `${parentPath}-${index}`
      const folder = isFolder(node)
      const opened = openPaths.value.has(path)
      rows.push({ node, path, depth, folder, opened })
      if (folder && opened && node.children?.length) {
        walk(node.children, path, depth + 1)
      }
    })
  }
  walk(resolvedFiles.value, '', 0)
  return rows
})

const toggle = (path) => {
  const next = new Set(openPaths.value)
  next.has(path) ? next.delete(path) : next.add(path)
  openPaths.value = next
}
</script>

<template>
  <VCard class="file-tree-card" rounded="lg" elevation="0">
    <div class="tree-heading">
      <div>
        <PhPackage :size="20" weight="duotone" />
        <strong>{{ title }}</strong>
        <VChip size="x-small" color="primary" variant="tonal">压缩包目录</VChip>
      </div>
      <span>{{ summaryText }}</span>
    </div>
    <VDivider />

    <div class="tree-list">
      <button
        v-for="row in flatRows"
        :key="row.path"
        class="tree-row"
        type="button"
        :style="{ '--depth': row.depth }"
        @click="row.folder && toggle(row.path)"
      >
        <PhCaretDown v-if="row.folder" :class="{ closed: !row.opened }" />
        <span v-else class="caret-space" />
        <PhFolderOpen v-if="row.folder && row.opened" class="folder-icon" weight="fill" />
        <PhFolder v-else-if="row.folder" class="folder-icon" weight="fill" />
        <PhFileCode v-else-if="row.node.type === 'code'" class="code-icon" />
        <PhFile v-else class="file-icon" />
        <span>{{ row.node.name }}</span>
      </button>
      <div v-if="!resolvedFiles.length" class="tree-empty">
        <PhPackage :size="28" weight="duotone" />
        <strong>暂无可展示的文件目录</strong>
        <span>当前资源未绑定可解析的服务器压缩包，网盘链接不会生成目录结构。</span>
      </div>
    </div>
  </VCard>
</template>

<style scoped>
.file-tree-card {
  border: 1px solid rgba(var(--v-theme-on-surface), .12);
  background: rgb(var(--v-theme-surface));
  color: rgb(var(--v-theme-on-surface));
}

.tree-heading {
  display: flex;
  padding: 17px 19px;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.tree-heading > div {
  display: flex;
  align-items: center;
  gap: 8px;
}

.tree-heading strong {
  font-size: 16px;
}

.tree-heading > span {
  color: rgba(var(--v-theme-on-surface), .52);
  font-size: 11px;
  white-space: nowrap;
}

.tree-list {
  padding: 9px 10px 14px;
}

.tree-empty{display:grid;min-height:130px;padding:22px;place-items:center;align-content:center;gap:6px;color:rgba(var(--v-theme-on-surface),.5);text-align:center}.tree-empty svg{color:rgb(var(--v-theme-primary))}.tree-empty strong{color:rgba(var(--v-theme-on-surface),.72);font-size:13px}.tree-empty span{font-size:11px;line-height:1.6}

.tree-row {
  display: flex;
  width: 100%;
  height: 38px;
  padding-right: 10px;
  padding-left: calc(10px + var(--depth) * 25px);
  align-items: center;
  gap: 7px;
  border: 0;
  border-radius: 7px;
  background: transparent;
  color: rgba(var(--v-theme-on-surface), .78);
  cursor: pointer;
  font-size: 12px;
  text-align: left;
}

.tree-row:hover {
  background: rgba(var(--v-theme-primary), .08);
  color: rgb(var(--v-theme-on-surface));
}

.tree-row svg {
  width: 15px;
  height: 15px;
  flex: none;
}

.tree-row svg:first-child {
  transition: transform .16s;
}

.tree-row svg:first-child.closed {
  transform: rotate(-90deg);
}

.caret-space {
  width: 15px;
}

.folder-icon {
  color: #e9ae35;
}

.code-icon {
  color: #4387e5;
}

.file-icon {
  color: rgba(var(--v-theme-on-surface), .54);
}

@media (max-width: 600px) {
  .tree-heading {
    padding: 14px;
  }

  .tree-heading > span {
    display: none;
  }

  .tree-list {
    padding: 6px;
  }

  .tree-row {
    height: 36px;
  }
}
</style>
