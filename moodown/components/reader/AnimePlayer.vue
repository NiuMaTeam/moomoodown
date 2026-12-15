<script setup>
import { PhArrowsOut, PhPause, PhPlay, PhSpeakerHigh } from '@phosphor-icons/vue'
defineProps({ item: { type: Object, required: true }, contentIndex: { type: Number, required: true }, categorySlug: { type: String, required: true } })
const playing = ref(false)
const catalog = ref(false)
</script>

<template>
  <div class="anime-reader">
    <ReaderHeader :item="item" :category-slug="categorySlug" :content-index="contentIndex" @open-catalog="catalog=true" />
    <main class="player-layout">
      <section>
        <div class="video-stage" @click="playing=!playing">
          <VImg :src="item.image" cover />
          <button class="play-main"><PhPause v-if="playing" weight="fill" /><PhPlay v-else weight="fill" /></button>
          <div class="controls"><button><PhPlay /></button><div class="progress"><i /></div><span>08:24 / 24:10</span><PhSpeakerHigh /><PhArrowsOut /></div>
        </div>
        <div class="episode-info"><span>EPISODE {{ contentIndex }}</span><h1>第 {{ contentIndex }} 集 · 故事开始的地方</h1><p>{{ item.description }}</p></div>
      </section>
      <aside><h2>选集</h2><NuxtLink v-for="index in 12" :key="index" :class="{ active:index===contentIndex }" :to="`/read/${categorySlug}/${item.id}/${index}`"><VImg :src="item.image" cover /><div><strong>第 {{ index }} 集</strong><span>24:10</span></div></NuxtLink></aside>
    </main>
  </div>
</template>

<style scoped>
.anime-reader{min-height:100vh;background:#f4f6f9}.player-layout{display:grid;width:min(1280px,calc(100% - 32px));margin:28px auto 60px;grid-template-columns:minmax(0,1fr) 290px;gap:18px}.video-stage{position:relative;aspect-ratio:16/9;overflow:hidden;border-radius:14px;background:#0c0f14;cursor:pointer}.video-stage .v-img{height:100%;opacity:.74}.play-main{position:absolute;top:50%;left:50%;display:grid;width:68px;height:68px;place-items:center;border:1px solid rgba(255,255,255,.65);border-radius:50%;background:rgba(25,34,48,.68);color:#fff;transform:translate(-50%,-50%)}.play-main svg{width:27px;height:27px}.controls{display:flex;position:absolute;right:0;bottom:0;left:0;height:50px;padding:0 16px;align-items:center;gap:10px;background:linear-gradient(transparent,rgba(0,0,0,.82));color:#fff}.controls button{border:0;background:none;color:#fff}.progress{height:3px;flex:1;background:rgba(255,255,255,.3)}.progress i{display:block;width:35%;height:100%;background:#3b82f6}.controls span{font-size:9px}.episode-info{margin-top:14px;padding:20px;border:1px solid #e1e6ed;border-radius:12px;background:#fff}.episode-info>span{color:#3b82f6;font-size:9px;font-weight:800}.episode-info h1{margin:7px 0;font-size:21px}.episode-info p{margin:0;color:#74808e;font-size:12px}.player-layout aside{height:fit-content;padding:15px;border:1px solid #e1e6ed;border-radius:12px;background:#fff}.player-layout aside h2{margin:0 0 12px;font-size:16px}.player-layout aside a{display:flex;padding:7px;gap:9px;border-radius:8px;color:#343c47}.player-layout aside a.active{background:#edf5ff;color:#2875df}.player-layout aside .v-img{width:84px;height:52px;flex:none;border-radius:6px}.player-layout aside a div{display:grid;align-content:center;gap:4px}.player-layout aside strong{font-size:11px}.player-layout aside span{color:#9099a4;font-size:9px}@media(max-width:850px){.player-layout{grid-template-columns:1fr}.player-layout aside{display:grid;grid-template-columns:repeat(3,1fr);gap:5px}.player-layout aside h2{grid-column:1/-1}}@media(max-width:600px){.player-layout{width:100%;margin-top:0}.video-stage{border-radius:0}.episode-info{margin:10px;border-radius:10px}.player-layout aside{margin:0 10px;grid-template-columns:repeat(2,1fr)}}
</style>
