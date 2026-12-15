<script setup>
import AppDateRangeField from '@/components/common/form/AppDateRangeField.vue'

const props = defineProps({
  modelValue: { type: Object, required: true },
  fields: { type: Array, default: () => [] },
  title: { type: String, default: '搜索条件' },
  description: { type: String, default: '' },
})

const emit = defineEmits(['update:modelValue', 'search', 'reset'])

const fieldCount = computed(() => Math.max(props.fields.length, 1))

function updateField(key, value) {
  emit('update:modelValue', { ...props.modelValue, [key]: value })
}
</script>

<template>
  <VCard v-if="fields.length" border class="app-table-search" elevation="0">
    <header class="search-heading">
      <div>
        <VIcon icon="mdi-filter-variant" size="18" />
        <h2>{{ title }}</h2>
      </div>
      <small v-if="description">{{ description }}</small>
    </header>

    <div class="search-fields" :style="{ '--search-field-count': fieldCount }">
      <template v-for="field in fields" :key="field.key">
        <VSelect
          v-if="field.type === 'select'"
          :model-value="modelValue[field.key]"
          :items="field.items || []"
          :item-title="field.itemTitle || 'title'"
          :item-value="field.itemValue || 'value'"
          :label="field.label"
          :placeholder="field.placeholder"
          :clearable="field.clearable"
          variant="outlined"
          density="compact"
          hide-details
          @update:model-value="updateField(field.key, $event)"
        />
        <AppDateRangeField
          v-else-if="field.type === 'daterange'"
          :model-value="modelValue[field.key] || []"
          :label="field.label"
          :placeholder="field.placeholder || '开始日期 ~ 结束日期'"
          :clearable="field.clearable !== false"
          @update:model-value="updateField(field.key, $event)"
        />
        <VTextField
          v-else
          :model-value="modelValue[field.key]"
          :label="field.label"
          :placeholder="field.placeholder"
          :type="field.type === 'number' ? 'number' : 'text'"
          :prepend-inner-icon="field.icon || (field.type === 'text' ? 'mdi-magnify' : undefined)"
          :clearable="field.clearable !== false"
          variant="outlined"
          density="compact"
          hide-details
          @update:model-value="updateField(field.key, $event)"
          @keyup.enter="$emit('search')"
        />
      </template>

      <div class="search-actions">
        <VBtn variant="outlined" prepend-icon="mdi-refresh" @click="$emit('reset')">重置</VBtn>
        <VBtn color="primary" prepend-icon="mdi-magnify" @click="$emit('search')">搜索</VBtn>
      </div>
    </div>
  </VCard>
</template>

<style scoped>
.app-table-search{padding:14px 16px;border-color:var(--admin-border)!important;background:rgb(var(--v-theme-surface));flex:none}
.search-heading{display:flex;margin-bottom:12px;align-items:center;justify-content:space-between}
.search-heading>div{display:flex;align-items:center;gap:7px}
.search-heading h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.search-heading .v-icon{color:rgb(var(--v-theme-primary))}
.search-heading small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.search-fields{
  display:grid;
  grid-template-columns:repeat(var(--search-field-count, 3), minmax(0, 1fr)) auto;
  align-items:center;
  gap:10px;
}
.search-actions{display:flex;gap:8px;flex:none}
.search-actions :deep(.v-btn){height:40px;font-size:var(--admin-font-sm);font-weight:500;letter-spacing:0}
@media(max-width:1000px){
  .search-fields{grid-template-columns:repeat(2, minmax(0, 1fr))}
  .search-actions{grid-column:1 / -1;justify-content:flex-end}
}
@media(max-width:620px){
  .app-table-search{padding:13px}
  .search-heading small{display:none}
  .search-fields{grid-template-columns:1fr}
  .search-actions .v-btn{flex:1}
}
</style>
