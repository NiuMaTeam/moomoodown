<script setup>
defineProps({
  nodes: { type: Array, default: () => [] },
  depth: { type: Number, default: 0 },
})

function formatSize(bytes) {
  const n = Number(bytes || 0)
  if (n < 1024) return `${n} B`
  if (n < 1048576) return `${(n / 1024).toFixed(1)} KB`
  if (n < 1073741824) return `${(n / 1048576).toFixed(2)} MB`
  return `${(n / 1073741824).toFixed(2)} GB`
}
</script>

<template>
  <ul class="dir-tree" :class="{ 'is-root': depth === 0 }">
    <li v-for="node in nodes" :key="node.relative_path || node.name">
      <div class="dir-tree__row">
        <VIcon
          :icon="node.node_type === 'directory' ? 'mdi-folder-outline' : 'mdi-file-outline'"
          size="16"
        />
        <span class="dir-tree__name">{{ node.name }}</span>
        <small v-if="node.node_type === 'file'">{{ formatSize(node.file_size) }}</small>
      </div>
      <AppArchiveDirectoryTree
        v-if="node.children?.length"
        :nodes="node.children"
        :depth="depth + 1"
      />
    </li>
  </ul>
</template>

<style scoped>
.dir-tree{margin:0;padding:0;list-style:none}
.dir-tree:not(.is-root){margin-left:14px;padding-left:10px;border-left:1px dashed var(--admin-border)}
.dir-tree__row{display:flex;align-items:center;gap:6px;min-height:26px;color:var(--admin-heading);font-size:var(--admin-font-xs)}
.dir-tree__name{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.dir-tree__row small{margin-left:auto;color:var(--admin-muted)}
</style>
