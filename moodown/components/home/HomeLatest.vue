<script setup>
defineProps({
  title: { type: String, default: '最新发布' },
  subtitle: { type: String, default: '每天更新值得关注的优质数字资源' },
  moreLink: { type: String, default: '/' },
  resources: { type: Array, default: () => [] }
})
</script>

<template>
  <section class="latest-section">
    <VContainer>
      <div class="latest-heading">
        <div>
          <h2>{{ title }}</h2>
          <p>{{ subtitle }}</p>
        </div>
        <VBtn class="more-card" variant="flat" :to="moreLink">查看更多 →</VBtn>
      </div>

      <div v-if="resources.length" class="latest-grid">
        <ResourceCard
          v-for="resource in resources"
          :key="resource.id || resource.slug"
          :resource="resource"
          :detail-to="resource.detailTo"
          publisher-mode="avatar"
        />
      </div>
      <div v-else class="empty-hint">暂无最新资源</div>
    </VContainer>
  </section>
</template>

<style scoped lang="scss">
.latest-section {
  padding: 0 0 96px;
}

.latest-heading {
  display: flex;
  margin-bottom: 28px;
  align-items: flex-end;
  justify-content: space-between;
}

.latest-heading h2 {
  margin: 0;
  color: rgb(var(--v-theme-on-background));
  font-size: 24px;
  letter-spacing: -0.04em;
}

.latest-heading p {
  margin: 7px 0 0;
  color: rgba(var(--v-theme-on-background), .58);
  font-size: 13px;
}

.more-card {
  border: 1px solid rgba(59, 130, 246, 0.16);
  border-radius: 11px;
  background: rgb(var(--v-theme-surface)) !important;
  box-shadow: 0 5px 14px rgba(38, 45, 57, 0.07);
  color: #3b82f6 !important;
  font-size: 13px;
}

.latest-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 16px;
}

.empty-hint {
  padding: 48px 16px;
  border-radius: 14px;
  background: rgb(var(--v-theme-surface));
  color: rgba(var(--v-theme-on-surface), .58);
  text-align: center;
}

@media (max-width: 1100px) {
  .latest-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}

@media (max-width: 850px) {
  .latest-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}

@media (max-width: 620px) {
  .latest-section { padding-bottom: 64px; }
  .latest-heading { margin-bottom: 16px; align-items: center; }
  .latest-heading h2 { font-size: 18px; }
  .latest-heading p { display: none; }
  .more-card {
    min-width: auto !important;
    height: 34px !important;
    padding: 0 10px !important;
    font-size: 11px;
  }
  .latest-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
}

@media (max-width: 390px) {
  .latest-grid { grid-template-columns: 1fr; }
}
</style>
