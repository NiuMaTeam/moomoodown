<script setup>
defineProps({
  filters: { type: Object, required: true },
  searchFields: { type: Array, default: () => [] },
  searchTitle: { type: String, default: '搜索条件' },
  searchDescription: { type: String, default: '' },
  headers: { type: Array, default: () => [] },
  items: { type: Array, default: () => [] },
  loading: Boolean,
  totalItems: { type: Number, default: 0 },
  itemValue: { type: [String, Function], default: 'id' },
  page: { type: Number, default: 1 },
  itemsPerPage: { type: Number, default: 10 },
  tableTitle: { type: String, default: '' },
  createText: { type: String, default: '新增' },
  showCreate: { type: Boolean, default: true },
  showSelect: Boolean,
  density: { type: String, default: null },
})

defineEmits([
  'update:filters', 'update:page', 'update:itemsPerPage', 'update:options',
  'search', 'reset', 'create', 'refresh', 'batchDelete',
])
</script>

<template>
  <div class="app-data-table-page">
    <AppDataTableSearch
      v-if="searchFields.length"
      :model-value="filters"
      :fields="searchFields"
      :title="searchTitle"
      :description="searchDescription"
      @update:model-value="$emit('update:filters', $event)"
      @search="$emit('search')"
      @reset="$emit('reset')"
    />
    <AppDataTable
      :headers="headers"
      :items="items"
      :loading="loading"
      :total-items="totalItems"
      :item-value="itemValue"
      :page="page"
      :items-per-page="itemsPerPage"
      :title="tableTitle"
      :create-text="createText"
      :show-create="showCreate"
      :show-select="showSelect"
      :density="density"
      @update:page="$emit('update:page', $event)"
      @update:items-per-page="$emit('update:itemsPerPage', $event)"
      @update:options="$emit('update:options', $event)"
      @create="$emit('create')"
      @refresh="$emit('refresh')"
      @batch-delete="$emit('batchDelete')"
    >
      <template v-for="(_, slotName) in $slots" #[slotName]="slotProps">
        <slot :name="slotName" v-bind="slotProps || {}" />
      </template>
    </AppDataTable>
  </div>
</template>

<style scoped>
.app-data-table-page{display:flex;height:100%;min-height:0;gap:12px;overflow:hidden;flex-direction:column}@media(max-width:700px){.app-data-table-page{height:auto;overflow:visible}}
</style>
