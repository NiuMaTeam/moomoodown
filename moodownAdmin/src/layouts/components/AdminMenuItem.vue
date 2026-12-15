<script setup>
import { PhCaretDown } from '@phosphor-icons/vue'

const props=defineProps({ item:{type:Object,required:true}, level:{type:Number,default:0} })
const emit=defineEmits(['navigate'])
const route=useRoute()
const activePath=computed(()=>String(route.meta.activePath||route.path))

function isPathActive(path){
  if(!path)return false
  if(path==='/')return activePath.value==='/'
  return activePath.value===path
}
function isTreeActive(item){return isPathActive(item.path)||item.children?.some(child=>isTreeActive(child))||false}
const expanded=ref(isTreeActive(props.item))
watch(activePath,()=>{if(isTreeActive(props.item))expanded.value=true})
</script>

<template>
  <div v-if="item.children?.length" class="recursive-menu-group" :class="[`menu-level-${level}`,{expanded,'ancestor-active':isTreeActive(item)}]">
    <VListItem :title="item.title" rounded="lg" @click="expanded=!expanded"><template #prepend><Component :is="item.icon" v-if="item.icon" /></template><template #append><PhCaretDown class="menu-caret" /></template></VListItem>
    <div class="menu-children"><div class="menu-children__clip"><div class="menu-children__inner"><AdminMenuItem v-for="child in item.children" :key="child.path||child.title" :item="child" :level="level+1" @navigate="emit('navigate')" /></div></div></div>
  </div>
  <VListItem v-else :to="item.path" :active="isPathActive(item.path)" :title="item.title" :class="`menu-level-${level}`" rounded="lg" @click="emit('navigate')"><template #prepend><Component :is="item.icon" v-if="item.icon" /></template></VListItem>
</template>

<style scoped>
.recursive-menu-group{display:block}.menu-children{display:grid;grid-template-rows:0fr;opacity:0;transition:grid-template-rows .2s cubic-bezier(.2,.8,.2,1),opacity .14s ease}.menu-children__clip{min-height:0;overflow:hidden}.menu-children__inner{position:relative;margin:2px 0 7px 18px;padding-left:8px;border-left:1px solid var(--admin-border)}.recursive-menu-group.expanded>.menu-children{grid-template-rows:1fr;opacity:1}.menu-caret{transition:transform .2s cubic-bezier(.2,.8,.2,1)}.recursive-menu-group.expanded>.v-list-item :deep(.menu-caret){transform:rotate(180deg)}.recursive-menu-group.ancestor-active>.v-list-item{color:rgb(var(--v-theme-primary));font-weight:600}.recursive-menu-group.ancestor-active>.v-list-item :deep(.v-list-item__overlay),.recursive-menu-group.ancestor-active>.v-list-item :deep(.v-list-item__underlay){opacity:0!important}.recursive-menu-group.ancestor-active>.v-list-item:hover{background:rgba(var(--v-theme-primary),.045)}
</style>
