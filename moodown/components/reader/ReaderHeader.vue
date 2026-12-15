<script setup>
import { PhArrowLeft, PhCaretLeft, PhCaretRight, PhList, PhMoon, PhSun } from '@phosphor-icons/vue'

const props = defineProps({
  item: { type: Object, required: true },
  categorySlug: { type: String, required: true },
  contentIndex: { type: Number, required: true },
  dark: { type: Boolean, default: false }
})

defineEmits(['toggle-theme', 'open-catalog'])

const contentPath = index => `/read/${props.categorySlug}/${props.item.id}/${Math.max(1, index)}`
</script>

<template>
  <header class="reader-header">
    <NuxtLink :to="`/resource/${categorySlug}/${item.id}`" class="back"><PhArrowLeft />返回作品</NuxtLink>
    <div class="reader-title"><strong>{{ item.title }}</strong><span>第 {{ contentIndex }} {{ categorySlug === 'anime' ? '集' : categorySlug === 'comics' ? '话' : '章' }}</span></div>
    <nav>
      <NuxtLink :to="contentPath(contentIndex - 1)"><PhCaretLeft />上一{{ categorySlug === 'anime' ? '集' : '章' }}</NuxtLink>
      <button type="button" @click="$emit('open-catalog')"><PhList />目录</button>
      <button type="button" @click="$emit('toggle-theme', $event)"><PhSun v-if="dark" /><PhMoon v-else /></button>
      <NuxtLink :to="contentPath(contentIndex + 1)">下一{{ categorySlug === 'anime' ? '集' : '章' }}<PhCaretRight /></NuxtLink>
    </nav>
  </header>
</template>

<style scoped>
.reader-header{display:grid;position:sticky;z-index:20;top:0;height:62px;padding:0 24px;grid-template-columns:1fr auto 1fr;align-items:center;border-bottom:1px solid rgba(128,139,153,.18);background:rgba(255,255,255,.9);backdrop-filter:blur(18px)}.back,.reader-header nav,.reader-header nav a,.reader-header nav button{display:flex;align-items:center}.back{gap:6px;color:#647080;font-size:13px}.reader-title{display:grid;justify-items:center}.reader-title strong{font-size:14px;line-height:1.45}.reader-title span{color:#8c96a3;font-size:13px;line-height:1.45}.reader-header nav{justify-content:flex-end;gap:5px}.reader-header nav a,.reader-header nav button{height:36px;padding:0 10px;gap:5px;border:0;border-radius:7px;background:transparent;color:#667180;cursor:pointer;font-size:13px;line-height:1}.reader-header nav svg{width:17px;height:17px}.reader-header nav a:hover,.reader-header nav button:hover{background:#eef4fc;color:#3b82f6}@media(max-width:700px){.reader-header{height:56px;padding:0 10px;grid-template-columns:auto 1fr auto}.reader-title strong{max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.reader-title span{font-size:12px}.reader-header nav a{display:none}.reader-header nav button{padding:0 7px;font-size:12px}.back{font-size:0}.back svg{width:20px}}
</style>
