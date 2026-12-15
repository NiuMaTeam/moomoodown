<script setup>
import draggable from 'vuedraggable'
import AppCategoryIcon from '@/components/common/icon/AppCategoryIcon.vue'
import { targetLabel } from '../config/navigationOptions'

const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  selectedId: { type: [Number, String], default: null },
  nestable: { type: Boolean, default: true },
})
const emit = defineEmits(['update:modelValue', 'select', 'add-child', 'remove', 'change'])

const list = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
})

const dragGroup = { name: 'nav-items', pull: true, put: true }

function onChange() {
  emit('change')
}

function ensureChildList(element) {
  if (!Array.isArray(element.children)) {
    element.children = []
  }
  return element.children
}
</script>

<template>
  <draggable
    v-model="list"
    class="nav-tree"
    tag="div"
    item-key="id"
    :group="dragGroup"
    handle=".nav-tree__handle"
    :animation="200"
    :fallback-on-body="true"
    :swap-threshold="0.65"
    @change="onChange"
  >
    <template #item="{ element }">
      <div
        class="nav-tree__node"
        :class="{ active: selectedId === element.id, disabled: Number(element.status) !== 1 }"
      >
        <div class="nav-tree__row" @click="emit('select', element)">
          <span class="nav-tree__handle" title="按住拖动，可拖进其他菜单成为子项" @click.stop>
            <VIcon icon="mdi-drag-vertical" size="20" />
          </span>
          <img v-if="element.icon_file?.url" :src="element.icon_file.url" alt="" class="nav-tree__image">
          <AppCategoryIcon v-else :name="element.icon_name || 'PhLink'" :size="18" class="nav-tree__icon" :style="{ color: element.icon_color || undefined }" />
          <div class="nav-tree__copy">
            <strong>{{ element.title }} <em v-if="element.badge_text" class="nav-tree__badge" :style="{ backgroundColor: element.badge_color, color: element.badge_text_color }">{{ element.badge_text }}</em></strong>
            <small>{{ targetLabel(element) }}</small>
          </div>
          <div class="nav-tree__actions" @click.stop>
            <VBtn
              icon="mdi-plus"
              size="x-small"
              variant="text"
              title="添加子菜单"
              @click="emit('add-child', element)"
            />
            <VBtn
              icon="mdi-delete-outline"
              size="x-small"
              variant="text"
              color="error"
              title="删除"
              @click="emit('remove', element)"
            />
          </div>
        </div>

        <div v-if="nestable" class="nav-tree__nest">
          <NavigationTree
            :model-value="ensureChildList(element)"
            :selected-id="selectedId"
            @update:model-value="(v) => { element.children = v; onChange() }"
            @select="emit('select', $event)"
            @add-child="emit('add-child', $event)"
            @remove="emit('remove', $event)"
            @change="onChange"
          />
        </div>
      </div>
    </template>
  </draggable>
</template>

<script>
export default { name: 'NavigationTree' }
</script>

<style scoped>
.nav-tree{
  display:flex;
  flex-direction:column;
  gap:8px;
  min-height:48px;
  width:100%;
}
.nav-tree:empty,
.nav-tree:not(:has(.nav-tree__node)){
  min-height:52px;
  border:1px dashed var(--admin-border);
  border-radius:8px;
  background:rgba(var(--v-theme-primary),.02);
}
.nav-tree__node{display:flex;flex-direction:column;gap:6px}
.nav-tree__row{
  display:grid;
  grid-template-columns:28px 20px 1fr auto;
  align-items:center;
  gap:8px;
  padding:10px 10px 10px 4px;
  border:1px solid var(--admin-border);
  border-radius:10px;
  background:rgb(var(--v-theme-surface));
  cursor:pointer;
  transition:border-color .15s ease,background .15s ease,box-shadow .15s ease;
}
.nav-tree__node.active>.nav-tree__row{
  border-color:rgb(var(--v-theme-primary));
  background:rgba(var(--v-theme-primary),.05);
  box-shadow:0 0 0 1px rgba(var(--v-theme-primary),.12);
}
.nav-tree__node.disabled>.nav-tree__row{opacity:.55}
.nav-tree__handle{
  display:grid;
  place-items:center;
  width:28px;
  height:28px;
  border-radius:6px;
  color:var(--admin-muted);
  cursor:grab;
  user-select:none;
  touch-action:none;
}
.nav-tree__handle:hover{background:rgba(var(--v-theme-on-surface),.06);color:var(--admin-heading)}
.nav-tree__handle:active{cursor:grabbing}
.nav-tree__icon{color:rgb(var(--v-theme-primary));opacity:.85}
.nav-tree__image{width:20px;height:20px;object-fit:contain;border-radius:4px}
.nav-tree__badge{display:inline-block;padding:1px 5px;margin-left:5px;border-radius:999px;font-size:9px;font-style:normal;line-height:1.5;vertical-align:1px}
.nav-tree__copy{display:grid;min-width:0;gap:2px}
.nav-tree__copy strong{
  color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600;
  overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
}
.nav-tree__copy small{
  color:var(--admin-muted);font-size:var(--admin-font-xs);
  overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
}
.nav-tree__actions{display:flex;gap:0}
.nav-tree__nest{
  margin-left:18px;
  padding-left:12px;
  border-left:2px dashed rgba(var(--v-theme-primary),.2);
}
</style>
