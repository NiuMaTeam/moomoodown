<script setup>
import { PhChartBar, PhTrendUp } from '@phosphor-icons/vue'

defineProps({
  title: { type: String, default: '资源亮点排行' },
  items: {
    type: Array,
    default: () => [
      { title: '完整度', value: '98%', desc: '资源结构、说明文档、预览图均已整理' },
      { title: '上手速度', value: '15 分钟', desc: '按说明完成部署或导入' },
      { title: '售后响应', value: '24h', desc: '购买后可提交问题与补档申请' }
    ]
  }
})
</script>

<template>
  <DetailModuleCard :title="title" subtitle="数字排序模块">
    <template #icon><PhChartBar weight="duotone" /></template>
    <div class="numbered-list">
      <article v-for="(entry, index) in items" :key="entry.title">
        <b>{{ String(index + 1).padStart(2, '0') }}</b>
        <div>
          <strong>{{ entry.title }}</strong>
          <p>{{ entry.desc }}</p>
        </div>
        <span><PhTrendUp weight="duotone" />{{ entry.value }}</span>
      </article>
    </div>
  </DetailModuleCard>
</template>

<style scoped>
.numbered-list{display:grid;gap:9px}.numbered-list article{display:grid;min-height:58px;padding:12px;grid-template-columns:38px minmax(0,1fr) auto;align-items:center;gap:12px;border:1px solid #edf1f5;border-radius:10px;background:linear-gradient(90deg,#f8fbff,#fff)}.numbered-list b{color:#c8d2df;font-size:20px;font-weight:900}.numbered-list strong{display:block;color:#26303d;font-size:14px}.numbered-list p{margin:3px 0 0;color:#7a8491;font-size:12px;line-height:1.5}.numbered-list span{display:flex;align-items:center;gap:4px;color:#3b82f6;font-size:12px;font-weight:750}.numbered-list svg{width:15px;height:15px}@media(max-width:600px){.numbered-list article{grid-template-columns:32px minmax(0,1fr)}.numbered-list span{grid-column:2;margin-top:2px}}
</style>
