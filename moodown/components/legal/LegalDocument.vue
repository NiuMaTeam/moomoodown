<script setup>
defineProps({
  eyebrow: { type: String, default: 'MOODOWN' },
  title: { type: String, required: true },
  description: { type: String, default: '' },
  updatedAt: { type: String, default: '2026 年 8 月 4 日' },
  sections: { type: Array, default: () => [] }
})
</script>

<template>
  <VContainer class="legal-page">
    <VCard class="legal-card" variant="flat">
      <header class="legal-heading">
        <span>{{ eyebrow }}</span>
        <h1>{{ title }}</h1>
        <p v-if="description">{{ description }}</p>
        <small>最近更新：{{ updatedAt }}</small>
      </header>

      <VDivider />

      <article class="legal-content">
        <section v-for="(section, index) in sections" :key="section.title">
          <h2><span>{{ String(index + 1).padStart(2, '0') }}</span>{{ section.title }}</h2>
          <p v-for="paragraph in section.paragraphs" :key="paragraph">{{ paragraph }}</p>
        </section>
      </article>
    </VCard>
  </VContainer>
</template>

<style scoped>
.legal-page{max-width:980px;padding-top:42px;padding-bottom:70px}.legal-card{overflow:hidden;border:1px solid rgba(var(--v-border-color),var(--v-border-opacity));background:rgb(var(--v-theme-surface));box-shadow:0 18px 55px rgba(15,23,42,.06)}.legal-heading{padding:42px 48px 34px}.legal-heading>span{color:rgb(var(--v-theme-primary));font-size:12px;font-weight:750;letter-spacing:.16em}.legal-heading h1{margin:10px 0 8px;color:rgba(var(--v-theme-on-surface),.94);font-size:30px;line-height:1.35}.legal-heading p{max-width:650px;margin:0 0 17px;color:rgba(var(--v-theme-on-surface),.62);font-size:14px;line-height:1.8}.legal-heading small{color:rgba(var(--v-theme-on-surface),.45);font-size:12px}.legal-content{display:grid;padding:34px 48px 48px;gap:31px}.legal-content section{scroll-margin-top:100px}.legal-content h2{display:flex;margin:0 0 13px;align-items:center;gap:10px;color:rgba(var(--v-theme-on-surface),.88);font-size:18px}.legal-content h2 span{color:rgb(var(--v-theme-primary));font-size:11px;letter-spacing:.08em}.legal-content p{margin:8px 0;color:rgba(var(--v-theme-on-surface),.68);font-size:14px;line-height:1.9}@media(max-width:600px){.legal-page{padding:18px 12px 45px}.legal-heading{padding:28px 22px 24px}.legal-heading h1{font-size:24px}.legal-content{padding:26px 22px 34px;gap:26px}.legal-content h2{font-size:16px}.legal-content p{font-size:13px}}
</style>
