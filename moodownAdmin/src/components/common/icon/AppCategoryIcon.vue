<script setup>
import * as PhosphorIcons from '@phosphor-icons/vue'
const props = defineProps({ name: { type: String, default: 'PhFile' }, size: { type: [Number, String], default: 18 }, weight: { type: String, default: 'duotone' } })
const semanticMap = { game: 'PhGameController', book: 'PhBookOpenText', comic: 'PhNewspaper', anime: 'PhPlay', code: 'PhCode', image: 'PhImage', app: 'PhAppWindow', article: 'PhArticle', forum: 'PhUsersThree', video: 'PhVideo', music: 'PhMusicNotes', template: 'PhSquaresFour', plugin: 'PhPuzzlePiece', material: 'PhPaintBrush', font: 'PhTextT', tool: 'PhToolbox', shop: 'PhStorefront', resource: 'PhPackage', reading: 'PhBooks', file: 'PhFile' }
const legacyMap = { 'mdi-gamepad-variant-outline': 'PhGameController', 'mdi-book-open-page-variant-outline': 'PhBookOpenText', 'mdi-bookshelf': 'PhBookshelf', 'mdi-newspaper-variant-outline': 'PhNewspaper', 'mdi-play-circle-outline': 'PhPlay', 'mdi-code-tags': 'PhCode', 'mdi-image-outline': 'PhImage', 'mdi-image-multiple-outline': 'PhImages', 'mdi-forum-outline': 'PhUsersThree', 'mdi-folder-outline': 'PhFile', 'mdi-home-outline': 'PhHouse', 'mdi-link-variant': 'PhLink' }
const normalizedName = computed(() => legacyMap[props.name] || semanticMap[props.name] || props.name || 'PhFile')
const component = computed(() => PhosphorIcons[normalizedName.value])
</script>
<template><component :is="component || PhosphorIcons.PhFile" :size="size" :weight="weight" /></template>
