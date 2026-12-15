<script setup>
defineProps({ page: { type: Number, default: 1 }, pages: { type: Number, default: 6 } })
defineEmits(['update:page'])
</script>

<template>
  <div class="pagination-wrap">
    <VPagination class="category-pagination" :model-value="page" :length="pages" :total-visible="5" density="compact" rounded="circle" @update:model-value="$emit('update:page', $event)" />
  </div>
</template>

<style scoped>
.pagination-wrap { display: flex; padding: 25px 0 45px; justify-content: center; }
.category-pagination :deep(.v-pagination__list) { gap: 3px; }
.category-pagination :deep(.v-btn) { width: 30px; height: 30px; min-width: 30px; font-size: 11px; }
.category-pagination :deep(.v-icon) { font-size: 17px; }
@media (max-width: 600px) { .pagination-wrap { padding: 20px 0 36px; } }
</style>
