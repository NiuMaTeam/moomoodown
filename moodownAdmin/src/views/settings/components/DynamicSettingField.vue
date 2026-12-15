<script setup>
const props = defineProps({ item: { type: Object, required: true }, modelValue: { default: null } })
const emit = defineEmits(['update:modelValue'])
const showSecret = ref(false)
const isStructured = computed(() => props.item.type === 'json' || props.item.type === 'array')
const isNumber = computed(() => props.item.type === 'integer' || props.item.type === 'decimal')
const isSecret = computed(() => /password|secret|private|token/i.test(props.item.key || ''))
const update = value => emit('update:modelValue', value)
</script>

<template>
  <div class="setting-field" :class="{ 'is-switch': item.type === 'boolean' }">
    <div class="field-copy">
      <div><strong>{{ item.name }}</strong><VChip v-if="item.is_public" size="x-small" variant="tonal" color="info">公开</VChip></div>
      <p v-if="item.description">{{ item.description }}</p>
      <code>{{ item.key }}</code>
    </div>
    <div class="field-control">
      <VSwitch v-if="item.type === 'boolean'" :model-value="modelValue" color="primary" density="compact" hide-details @update:model-value="update" />
      <VSelect v-else-if="item.options?.length" :model-value="modelValue" :items="item.options" item-title="label" item-value="value" variant="outlined" density="comfortable" hide-details @update:model-value="update" />
      <VTextarea v-else-if="isStructured" :model-value="modelValue" rows="5" auto-grow variant="outlined" density="comfortable" hide-details class="json-field" spellcheck="false" @update:model-value="update" />
      <VTextField v-else-if="isNumber" :model-value="modelValue" type="number" variant="outlined" density="comfortable" hide-details @update:model-value="update" />
      <VTextField v-else :model-value="modelValue" :type="isSecret && !showSecret ? 'password' : 'text'" variant="outlined" density="comfortable" hide-details @update:model-value="update">
        <template v-if="isSecret" #append-inner><VBtn :icon="showSecret ? 'mdi-eye-off-outline' : 'mdi-eye-outline'" variant="text" size="x-small" title="显示或隐藏" @click="showSecret = !showSecret" /></template>
      </VTextField>
    </div>
  </div>
</template>

<style scoped>
.setting-field{display:grid;padding:18px 20px;grid-template-columns:minmax(220px,320px) minmax(260px,520px);align-items:start;justify-content:space-between;gap:30px;border-bottom:1px solid var(--admin-border)}.setting-field:last-child{border-bottom:0}.field-copy{min-width:0;padding-top:5px}.field-copy>div{display:flex;align-items:center;gap:7px}.field-copy strong{color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600}.field-copy p{max-width:420px;margin:5px 0 0;color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.65}.field-copy code{display:inline-block;margin-top:7px;color:rgba(var(--v-theme-on-surface),.45);font-family:Consolas,monospace;font-size:10px}.field-control{width:100%;min-width:0}.field-control :deep(.v-field__input),.field-control :deep(.v-select__selection){font-size:var(--admin-font-sm)}.is-switch{grid-template-columns:1fr auto;align-items:center}.is-switch .field-copy{padding-top:0}.json-field :deep(.v-field__input){font-family:'JetBrains Mono',Consolas,monospace;font-size:11px;line-height:1.65}@media(max-width:720px){.setting-field{grid-template-columns:1fr;padding:16px;gap:10px}.is-switch{grid-template-columns:1fr auto}.field-copy code{display:none}}
</style>
