<script setup>
const props = defineProps({
  config: { type: Object, required: true }
})

const emit = defineEmits(['update:sort', 'update:filters'])

const activeSort = ref(props.config.sorts?.[0]?.value || 'latest')
const direction = ref('desc')
const selected = reactive({})
const switches = reactive({})

const resetState = () => {
  Object.keys(selected).forEach(key => delete selected[key])
  Object.keys(switches).forEach(key => delete switches[key])

  props.config.groups.forEach(group => {
    selected[group.key] = group.options[0]?.value ?? null
  })
  props.config.switches.forEach(item => {
    switches[item.key] = false
  })
  activeSort.value = props.config.sorts?.[0]?.value || 'latest'
  direction.value = 'desc'
}

const publishFilters = () => {
  emit('update:filters', {
    values: { ...selected },
    switches: { ...switches },
    direction: direction.value
  })
}

const setFilter = (key, value) => {
  selected[key] = value
  publishFilters()
}

const setSwitch = (key, value) => {
  switches[key] = value
  publishFilters()
}

const setSort = value => {
  activeSort.value = value
  emit('update:sort', value)
}

const setDirection = value => {
  direction.value = value
  publishFilters()
}

watch(() => props.config, resetState, { deep: true })
resetState()
</script>

<template>
  <div class="toolbar-wrap">
    <section class="filter-panel">
      <div
        v-for="group in config.groups"
        :key="group.key"
        class="filter-group"
      >
        <strong>{{ group.label }}</strong>
        <div class="option-row">
          <VBtn
            v-for="option in group.options"
            :key="option.value"
            size="small"
            :variant="selected[group.key] === option.value ? 'flat' : 'outlined'"
            :color="selected[group.key] === option.value ? 'primary' : undefined"
            class="filter-option"
            :class="{ active: selected[group.key] === option.value }"
            @click="setFilter(group.key, option.value)"
          >
            {{ option.label }}
          </VBtn>
        </div>
      </div>

      <div v-if="config.switches.length" class="switch-row">
        <label
          v-for="item in config.switches"
          :key="item.key"
          class="status-switch"
        >
          <VSwitch
            :model-value="switches[item.key]"
            hide-details
            density="compact"
            color="primary"
            @update:model-value="setSwitch(item.key, $event)"
          />
          {{ item.label }}
        </label>
      </div>

      <div v-if="config.sorts.length" class="sort-row">
        <strong>排序方式</strong>
        <div class="option-row">
          <VBtn
            v-for="item in config.sorts"
            :key="item.value"
            size="small"
            :variant="activeSort === item.value ? 'flat' : 'outlined'"
            :color="activeSort === item.value ? 'primary' : undefined"
            class="filter-option"
            :class="{ active: activeSort === item.value }"
            @click="setSort(item.value)"
          >
            {{ item.label }}
          </VBtn>

          <span class="direction-label">顺序</span>
          <VBtn
            v-for="item in [{ label: '降序', value: 'desc' }, { label: '升序', value: 'asc' }]"
            :key="item.value"
            size="small"
            :variant="direction === item.value ? 'flat' : 'outlined'"
            :color="direction === item.value ? 'primary' : undefined"
            class="filter-option direction-option"
            :class="{ active: direction === item.value }"
            @click="setDirection(item.value)"
          >
            {{ item.label }}
          </VBtn>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped lang="scss">
.toolbar-wrap { position: relative; }

.filter-panel {
  position: relative;
  padding: 8px 190px 22px 24px;
  background: transparent;
}

.filter-panel > * { position: relative; z-index: 1; }
.filter-group + .filter-group { margin-top: 17px; }

.filter-group strong,
.sort-row strong {
  display: block;
  margin-bottom: 8px;
  font-size: 12px;
  font-weight: 600;
}

.option-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}

.filter-option {
  min-width: 64px;
  height: 31px !important;
  padding: 0 12px !important;
  border-radius: 7px !important;
  color: #2872ec;
  font-size: 11px;
  letter-spacing: 0;
  text-transform: none;
}

.filter-option:not(.active) {
  border-color: #91b8ff;
  background: #fff;
}

.filter-option.active {
  background: #3b82f6 !important;
  color: #fff !important;
  font-weight: 700;
}

.switch-row {
  display: flex;
  margin-top: 15px;
  flex-wrap: wrap;
  gap: 18px;
}

.status-switch {
  display: flex;
  width: max-content;
  align-items: center;
  gap: 5px;
  font-size: 13px;
}

.status-switch .v-switch { flex: none; }
.sort-row { margin-top: 16px; }
.direction-label { margin-left: 8px; font-size: 11px; }

@media (max-width: 700px) {
  .toolbar-wrap { display: none; }
}
</style>
