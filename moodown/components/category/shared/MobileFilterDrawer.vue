<script setup>
const props = defineProps({
  modelValue: Boolean,
  config: { type: Object, required: true }
})

const emit = defineEmits(['update:modelValue', 'apply'])
const values = reactive({})
const switches = reactive({})
const sort = ref('latest')
const direction = ref('desc')

const resetState = () => {
  Object.keys(values).forEach(key => delete values[key])
  Object.keys(switches).forEach(key => delete switches[key])

  props.config.groups.forEach(group => {
    values[group.key] = group.options[0]?.value ?? null
  })
  props.config.switches.forEach(item => {
    switches[item.key] = false
  })
  sort.value = props.config.sorts?.[0]?.value || 'latest'
  direction.value = 'desc'
}

const apply = () => {
  emit('apply', {
    values: { ...values },
    switches: { ...switches },
    sort: sort.value,
    direction: direction.value
  })
  emit('update:modelValue', false)
}

watch(() => props.config, resetState, { deep: true })
resetState()
</script>

<template>
  <VNavigationDrawer
    :model-value="modelValue"
    location="right"
    temporary
    :width="320"
    class="category-filter-drawer"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <div class="filter-drawer">
      <div class="drawer-heading">
        <span>筛选资源</span>
        <small>筛选项由当前分类配置生成</small>
      </div>

      <VSelect
        v-for="group in config.groups"
        :key="group.key"
        v-model="values[group.key]"
        :label="group.label"
        :items="group.options"
        item-title="label"
        item-value="value"
        variant="outlined"
        density="comfortable"
      />

      <VSelect
        v-if="config.sorts.length"
        v-model="sort"
        label="排序方式"
        :items="config.sorts"
        item-title="label"
        item-value="value"
        variant="outlined"
        density="comfortable"
      />

      <VBtnToggle
        v-model="direction"
        mandatory
        color="primary"
        density="comfortable"
        class="direction-toggle"
      >
        <VBtn value="desc">降序</VBtn>
        <VBtn value="asc">升序</VBtn>
      </VBtnToggle>

      <VSwitch
        v-for="item in config.switches"
        :key="item.key"
        v-model="switches[item.key]"
        :label="item.label"
        color="primary"
        density="compact"
        hide-details
      />

      <VBtn block color="primary" class="apply-filter-btn" @click="apply">
        应用筛选
      </VBtn>
    </div>
  </VNavigationDrawer>
</template>

<style scoped lang="scss">
.filter-drawer { padding: 24px 18px; }

.drawer-heading {
  display: flex;
  margin-bottom: 24px;
  flex-direction: column;
  gap: 4px;
}

.drawer-heading span {
  font-size: 19px;
  font-weight: 750;
}

.drawer-heading small {
  color: #8a929e;
  font-size: 11px;
}

.filter-drawer .v-input { margin-bottom: 10px; }

.direction-toggle {
  width: 100%;
  margin: 0 0 12px;
}

.direction-toggle .v-btn { flex: 1; }

.apply-filter-btn {
  height: 42px;
  margin-top: 18px;
  color: #fff !important;
  font-weight: 700;
}
</style>
