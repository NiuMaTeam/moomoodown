<script setup>
import { useNotificationStore } from '@/stores/notification'
import { getSettingsByGroup, saveSettings } from '@/api/settings'
import { getApiError } from '@/api/http'

const notification = useNotificationStore()
const loading = ref(false)
const saving = ref(false)
const loaded = ref(false)

const defaults = () => ({
  'sign_in.enabled': true,
  'sign_in.base_points': 5,
  'sign_in.experience': 10,
  'sign_in.bonus_points': 2,
  'sign_in.consecutive_days': 7,
  'sign_in.reset_on_break': true,
})

const form = reactive(defaults())
const snapshot = ref('')

const dirty = computed(() => loaded.value && JSON.stringify(form) !== snapshot.value)

const previewNormal = computed(() => ({
  points: Math.max(0, Number(form['sign_in.base_points']) || 0),
  experience: Math.max(0, Number(form['sign_in.experience']) || 0),
}))

const previewStreak = computed(() => ({
  points: previewNormal.value.points + Math.max(0, Number(form['sign_in.bonus_points']) || 0),
  experience: previewNormal.value.experience,
  days: Math.max(1, Number(form['sign_in.consecutive_days']) || 1),
}))

function takeSnapshot() {
  snapshot.value = JSON.stringify(form)
}

async function load() {
  loading.value = true
  try {
    const result = await getSettingsByGroup('sign_in')
    const items = result?.items || []
    Object.assign(form, defaults())
    for (const item of items) {
      if (Object.prototype.hasOwnProperty.call(form, item.key)) {
        form[item.key] = item.value
      }
    }
    takeSnapshot()
    loaded.value = true
  } catch (error) {
    notification.error(getApiError(error, '签到规则加载失败'))
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  try {
    await saveSettings('sign_in', { ...form })
    takeSnapshot()
    notification.success('签到规则已保存')
  } catch (error) {
    notification.error(getApiError(error, '保存失败'))
  } finally {
    saving.value = false
  }
}

function reset() {
  if (!snapshot.value) return
  Object.assign(form, JSON.parse(snapshot.value))
}

onMounted(load)
</script>

<template>
  <div class="signin-page">
    <div class="page-toolbar">
      <div>
        <h2>积分签到规则</h2>
        <p>设置每日签到奖励与连续签到策略。VIP 额外积分请到「VIP 档位」配置。</p>
      </div>
      <div class="toolbar-actions">
        <VChip v-if="dirty" size="small" color="warning" variant="tonal">未保存</VChip>
        <VBtn variant="text" :disabled="loading || saving || !dirty" @click="reset">还原</VBtn>
        <VBtn variant="tonal" :loading="loading && !saving" prepend-icon="mdi-refresh" @click="load">刷新</VBtn>
        <VBtn color="primary" :loading="saving" :disabled="!dirty" prepend-icon="mdi-content-save-outline" @click="save">
          保存规则
        </VBtn>
      </div>
    </div>

    <div v-if="loading && !loaded" class="loading-wrap">
      <VProgressCircular indeterminate color="primary" size="36" />
    </div>

    <div v-else class="page-layout admin-form">
      <div class="form-column">
        <VCard border class="section-card">
          <div class="section-head">
            <VIcon icon="mdi-toggle-switch-outline" size="20" />
            <div>
              <h3>功能开关</h3>
              <p>控制前台是否开放每日签到</p>
            </div>
          </div>
          <div class="switch-row">
            <div>
              <strong>启用签到</strong>
              <small>关闭后用户无法签到，已有记录不受影响</small>
            </div>
            <VSwitch v-model="form['sign_in.enabled']" color="primary" density="compact" hide-details />
          </div>
        </VCard>

        <VCard border class="section-card" :class="{ dimmed: !form['sign_in.enabled'] }">
          <div class="section-head">
            <VIcon icon="mdi-gift-outline" size="20" />
            <div>
              <h3>每日奖励</h3>
              <p>每次成功签到固定发放的积分与经验</p>
            </div>
          </div>
          <div class="field-grid">
            <div class="field-item">
              <label>基础签到积分</label><small>对应签到流水中的 base_points</small>
              <VTextField v-model.number="form['sign_in.base_points']" type="number" min="0" variant="outlined" density="comfortable" suffix="分" hide-details />
            </div>
            <div class="field-item">
              <label>签到经验</label><small>计入用户成长等级经验</small>
              <VTextField v-model.number="form['sign_in.experience']" type="number" min="0" variant="outlined" density="comfortable" suffix="EXP" hide-details />
            </div>
          </div>
        </VCard>

        <VCard border class="section-card" :class="{ dimmed: !form['sign_in.enabled'] }">
          <div class="section-head">
            <VIcon icon="mdi-calendar-check-outline" size="20" />
            <div>
              <h3>连续签到</h3>
              <p>连续达标后额外奖励，断签策略可配置</p>
            </div>
          </div>
          <div class="field-grid">
            <div class="field-item">
              <label>连续门槛</label><small>连续签到达到该天数后发放奖励</small>
              <VTextField v-model.number="form['sign_in.consecutive_days']" type="number" min="1" variant="outlined" density="comfortable" suffix="天" hide-details />
            </div>
            <div class="field-item">
              <label>额外奖励积分</label><small>达标当天额外发放，叠加在基础积分上</small>
              <VTextField v-model.number="form['sign_in.bonus_points']" type="number" min="0" variant="outlined" density="comfortable" suffix="分" hide-details />
            </div>
          </div>
          <div class="switch-row nested">
            <div>
              <strong>中断后重置连续天数</strong>
              <small>开启后漏签会从 1 天重新累计；关闭则可按业务保留进度</small>
            </div>
            <VSwitch v-model="form['sign_in.reset_on_break']" color="primary" density="compact" hide-details />
          </div>
        </VCard>
      </div>

      <aside class="preview-column">
        <VCard border class="preview-card">
          <div class="preview-head">
            <h3>奖励预览</h3>
            <p>按当前规则估算用户单次签到所得</p>
          </div>

          <div v-if="!form['sign_in.enabled']" class="preview-off">
            <VIcon icon="mdi-pause-circle-outline" size="28" />
            <strong>签到已关闭</strong>
            <small>开启后前台才会展示签到入口</small>
          </div>

          <template v-else>
            <div class="preview-block">
              <label>普通签到</label>
              <div class="reward-line">
                <span>+{{ previewNormal.points }}</span>
                <small>积分</small>
              </div>
              <div class="reward-line secondary">
                <span>+{{ previewNormal.experience }}</span>
                <small>经验</small>
              </div>
            </div>

            <div class="preview-block accent">
              <label>连续 {{ previewStreak.days }} 天达标</label>
              <div class="reward-line">
                <span>+{{ previewStreak.points }}</span>
                <small>积分（含奖励）</small>
              </div>
              <div class="reward-line secondary">
                <span>+{{ previewStreak.experience }}</span>
                <small>经验</small>
              </div>
              <p class="formula">
                {{ previewNormal.points }} 基础
                + {{ Math.max(0, Number(form['sign_in.bonus_points']) || 0) }} 连续奖励
                <template v-if="form['sign_in.reset_on_break']"> · 断签重置</template>
                <template v-else> · 断签不重置</template>
              </p>
            </div>
          </template>

          <RouterLink class="vip-link" to="/membership/levels">
            <VIcon icon="mdi-crown-outline" size="18" />
            <div>
              <strong>VIP 额外积分</strong>
              <small>各档位每日签到额外积分会再叠加</small>
            </div>
            <VIcon icon="mdi-chevron-right" size="18" />
          </RouterLink>
        </VCard>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.signin-page {
  height: 100%;
  min-height: 0;
  padding: 12px 0 24px;
  overflow: auto;
}

.page-toolbar {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 14px;
}

.page-toolbar h2 {
  margin: 0;
  color: var(--admin-heading);
  font-size: var(--admin-font-xl);
  font-weight: 650;
}

.page-toolbar p {
  margin: 6px 0 0;
  max-width: 520px;
  color: var(--admin-muted);
  font-size: var(--admin-font-sm);
  line-height: var(--admin-line-normal);
}

.toolbar-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: flex-end;
  gap: 8px;
  flex: none;
}

.loading-wrap {
  display: grid;
  min-height: 280px;
  place-items: center;
}

.page-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 300px;
  align-items: start;
  gap: 14px;
}

.form-column,
.preview-column {
  display: grid;
  gap: 12px;
}

.section-card {
  padding: 18px 18px 16px;
}

.section-card.dimmed {
  opacity: .55;
}

.section-head {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin-bottom: 16px;
}

.section-head > .v-icon {
  margin-top: 1px;
  color: rgb(var(--v-theme-primary));
}

.section-head h3 {
  margin: 0;
  color: var(--admin-heading);
  font-size: var(--admin-font-md);
  font-weight: 650;
}

.section-head p {
  margin: 3px 0 0;
  color: var(--admin-muted);
  font-size: var(--admin-font-xs);
}

.field-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px 14px;
}

.field-item {
  display: grid;
  grid-template-rows: 20px 30px 48px;
  min-width: 0;
}

.field-item > label {
  align-self: start;
  color: var(--admin-heading);
  font-size: var(--admin-font-sm);
  font-weight: 600;
}

.field-item > small {
  align-self: start;
  color: var(--admin-muted);
  font-size: var(--admin-font-xs);
  line-height: 1.45;
}

.field-item :deep(.v-field) {
  height: 48px;
}

.field-item :deep(.v-field__input) {
  min-height: 48px;
  height: 48px;
  padding-top: 0;
  padding-bottom: 0;
  line-height: 48px;
  font-variant-numeric: tabular-nums;
}

.field-item :deep(.v-field__suffix) {
  display: flex;
  align-self: stretch;
  align-items: center;
  min-width: 34px;
  height: 48px;
  padding: 0;
  justify-content: flex-end;
  color: var(--admin-muted);
  font-size: var(--admin-font-xs);
  line-height: 1;
  white-space: nowrap;
}

.field-item :deep(input[type='number']) {
  appearance: textfield;
  -moz-appearance: textfield;
}

.field-item :deep(input[type='number']::-webkit-inner-spin-button),
.field-item :deep(input[type='number']::-webkit-outer-spin-button) {
  margin: 0;
  appearance: none;
  -webkit-appearance: none;
}

.switch-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 4px 0;
}

.switch-row.nested {
  margin-top: 14px;
  padding-top: 14px;
  border-top: 1px solid var(--admin-border);
}

.switch-row strong {
  display: block;
  color: var(--admin-heading);
  font-size: var(--admin-font-sm);
  font-weight: 600;
}

.switch-row small {
  display: block;
  margin-top: 3px;
  color: var(--admin-muted);
  font-size: var(--admin-font-xs);
  line-height: var(--admin-line-normal);
}

.preview-card {
  position: sticky;
  top: 0;
  padding: 18px;
}

.preview-head h3 {
  margin: 0;
  color: var(--admin-heading);
  font-size: var(--admin-font-lg);
  font-weight: 650;
}

.preview-head p {
  margin: 5px 0 0;
  color: var(--admin-muted);
  font-size: var(--admin-font-xs);
  line-height: var(--admin-line-normal);
}

.preview-off {
  display: grid;
  margin-top: 18px;
  padding: 22px 12px;
  place-items: center;
  gap: 6px;
  border-radius: 8px;
  background: rgba(var(--v-theme-on-surface), .03);
  text-align: center;
}

.preview-off .v-icon { color: var(--admin-muted); }
.preview-off strong {
  color: var(--admin-heading);
  font-size: var(--admin-font-sm);
}
.preview-off small { color: var(--admin-muted); font-size: var(--admin-font-xs); }

.preview-block {
  margin-top: 14px;
  padding: 14px;
  border-radius: 8px;
  background: rgba(var(--v-theme-on-surface), .03);
}

.preview-block.accent {
  background: rgba(var(--v-theme-primary), .08);
}

.preview-block label {
  display: block;
  margin-bottom: 8px;
  color: var(--admin-muted);
  font-size: var(--admin-font-xs);
  font-weight: 600;
}

.reward-line {
  display: flex;
  align-items: baseline;
  gap: 6px;
}

.reward-line span {
  color: var(--admin-heading);
  font-size: 22px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  line-height: 1.1;
}

.reward-line small {
  color: var(--admin-muted);
  font-size: var(--admin-font-xs);
}

.reward-line.secondary {
  margin-top: 6px;
}

.reward-line.secondary span {
  font-size: 16px;
  font-weight: 650;
}

.formula {
  margin: 10px 0 0;
  color: var(--admin-muted);
  font-size: var(--admin-font-xs);
  line-height: var(--admin-line-normal);
}

.vip-link {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-top: 14px;
  padding: 12px;
  border: 1px solid var(--admin-border);
  border-radius: 8px;
  color: inherit;
  text-decoration: none;
  transition: background .15s ease;
}

.vip-link:hover {
  background: rgba(var(--v-theme-primary), .04);
}

.vip-link > .v-icon:first-child {
  color: rgb(var(--v-theme-primary));
}

.vip-link strong {
  display: block;
  color: var(--admin-heading);
  font-size: var(--admin-font-sm);
  font-weight: 600;
}

.vip-link small {
  display: block;
  margin-top: 2px;
  color: var(--admin-muted);
  font-size: var(--admin-font-xs);
}

.vip-link > div { flex: 1; min-width: 0; }
.vip-link > .v-icon:last-child { color: var(--admin-muted); }

@media (max-width: 960px) {
  .page-layout { grid-template-columns: 1fr; }
  .preview-card { position: static; }
}

@media (max-width: 700px) {
  .page-toolbar { flex-direction: column; }
  .toolbar-actions { width: 100%; justify-content: flex-start; }
  .field-grid { grid-template-columns: 1fr; }
  .switch-row { align-items: flex-start; flex-direction: column; }
}
</style>
