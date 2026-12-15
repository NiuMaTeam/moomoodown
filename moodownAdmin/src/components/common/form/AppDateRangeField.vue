<script setup>
/**
 * 日期范围选择
 * v-model: ['YYYY-MM-DD', 'YYYY-MM-DD'] | []
 */
const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  label: { type: String, default: '日期范围' },
  placeholder: { type: String, default: '开始日期 ~ 结束日期' },
  clearable: { type: Boolean, default: true },
  density: { type: String, default: 'compact' },
  variant: { type: String, default: 'outlined' },
  prependInnerIcon: { type: String, default: 'mdi-calendar-range' },
  hideDetails: { type: [Boolean, String], default: true },
})

const emit = defineEmits(['update:modelValue'])

const menu = ref(false)
/** @type {import('vue').Ref<Date[]>} */
const draft = ref([])

function toYmd(value) {
  if (!value) return ''
  if (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}/.test(value)) return value.slice(0, 10)
  const date = value instanceof Date ? value : new Date(value)
  if (Number.isNaN(date.getTime())) return ''
  const y = date.getFullYear()
  const m = String(date.getMonth() + 1).padStart(2, '0')
  const d = String(date.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

function toDate(value) {
  if (!value) return null
  if (value instanceof Date && !Number.isNaN(value.getTime())) return value
  const ymd = toYmd(value)
  if (!ymd) return null
  const [y, m, d] = ymd.split('-').map(Number)
  return new Date(y, m - 1, d)
}

function rangeBounds(list) {
  const days = (Array.isArray(list) ? list : [])
    .map(toYmd)
    .filter(Boolean)
    .sort()
  if (!days.length) return []
  if (days.length === 1) return [days[0]]
  return [days[0], days[days.length - 1]]
}

const displayText = computed(() => {
  const bounds = rangeBounds(props.modelValue)
  if (!bounds.length) return ''
  if (bounds.length === 1) return bounds[0]
  return `${bounds[0]} ~ ${bounds[1]}`
})

const hintText = computed(() => {
  const bounds = rangeBounds(draft.value)
  if (bounds.length >= 2) return `${bounds[0]} ~ ${bounds[1]}`
  if (bounds.length === 1) return `已选开始：${bounds[0]}，请再选结束日期`
  return '先选开始日期，再选结束日期'
})

watch(menu, (open) => {
  if (!open) return
  const bounds = rangeBounds(props.modelValue)
  draft.value = bounds.map(toDate).filter(Boolean)
})

function onPickerUpdate(value) {
  const dates = Array.isArray(value) ? value : (value ? [value] : [])
  draft.value = dates
  const bounds = rangeBounds(dates)
  if (bounds.length >= 2) {
    emit('update:modelValue', [bounds[0], bounds[1]])
    menu.value = false
  }
}

function clear() {
  draft.value = []
  emit('update:modelValue', [])
}

function confirm() {
  const bounds = rangeBounds(draft.value)
  if (bounds.length === 1) emit('update:modelValue', [bounds[0], bounds[0]])
  else if (bounds.length >= 2) emit('update:modelValue', [bounds[0], bounds[1]])
  else emit('update:modelValue', [])
  menu.value = false
}
</script>

<template>
  <div class="app-date-range">
    <VMenu
      v-model="menu"
      :close-on-content-click="false"
      location="bottom start"
      offset="6"
      content-class="app-date-range-menu"
    >
      <template #activator="{ props: menuProps }">
        <VTextField
          v-bind="menuProps"
          :model-value="displayText"
          :label="label"
          :placeholder="placeholder"
          :density="density"
          :variant="variant"
          :prepend-inner-icon="prependInnerIcon"
          :clearable="clearable && !!displayText"
          :hide-details="hideDetails"
          readonly
          @click:clear.stop.prevent="clear"
        />
      </template>

      <VCard class="app-date-range__panel" border flat>
        <div class="app-date-range__hint">
          <VIcon icon="mdi-calendar-range" size="15" />
          <span>{{ hintText }}</span>
        </div>
        <VDatePicker
          :model-value="draft"
          multiple="range"
          color="primary"
          hide-header
          show-adjacent-months
          width="300"
          @update:model-value="onPickerUpdate"
        />
        <div class="app-date-range__actions">
          <VBtn variant="text" size="small" @click="clear(); menu = false">清空</VBtn>
          <VSpacer />
          <VBtn variant="text" size="small" @click="menu = false">取消</VBtn>
          <VBtn color="primary" size="small" :disabled="!draft.length" @click="confirm">确定</VBtn>
        </div>
      </VCard>
    </VMenu>
  </div>
</template>

<style scoped>
.app-date-range{
  width:100%;
  min-width:0;
}
.app-date-range :deep(.v-input),
.app-date-range :deep(.v-field){
  width:100%;
}
.app-date-range :deep(.v-field__input){
  overflow:hidden;
  text-overflow:ellipsis;
  white-space:nowrap;
  letter-spacing:0;
}
.app-date-range__panel{
  width:300px;
  overflow:hidden;
  border-radius:12px !important;
  background:rgb(var(--v-theme-surface));
}
.app-date-range__panel :deep(.v-date-picker),
.app-date-range__panel :deep(.v-picker),
.app-date-range__panel :deep(.v-picker__body){
  width:300px !important;
  min-width:0 !important;
  max-width:300px !important;
}
.app-date-range__hint{
  display:flex;
  align-items:center;
  gap:6px;
  padding:10px 12px 2px;
  color:var(--admin-muted);
  font-size:var(--admin-font-xs);
  line-height:1.4;
}
.app-date-range__actions{
  display:flex;
  align-items:center;
  gap:4px;
  padding:2px 8px 8px;
  border-top:1px solid var(--admin-border);
}
</style>

<style>
/* teleported menu content */
.app-date-range-menu{
  width:300px !important;
  min-width:0 !important;
  max-width:300px !important;
  box-shadow:0 10px 28px rgba(25,33,61,.12) !important;
}
</style>
