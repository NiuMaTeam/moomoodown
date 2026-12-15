<script setup>
defineProps({
  modelValue: String,
  items: { type: Array, default: () => [] },
  /** 推荐项 value 列表，会显示「推荐」角标 */
  recommended: { type: Array, default: () => [] },
})
defineEmits(['update:modelValue'])

function isRecommended(value, recommended) {
  return Array.isArray(recommended) && recommended.includes(value)
}
</script>

<template>
  <div class="template-grid">
    <button
      v-for="item in items"
      :key="item.value"
      type="button"
      class="template-option"
      :class="{
        active: modelValue === item.value,
        recommended: isRecommended(item.value, recommended),
      }"
      @click="$emit('update:modelValue', item.value)"
    >
      <span v-if="isRecommended(item.value, recommended)" class="template-option__badge">推荐</span>
      <span class="template-option__check"><VIcon icon="mdi-check" size="13" /></span>
      <div class="template-preview" :class="`preview-${item.preview}`">
        <VIcon :icon="item.icon" size="20" />
        <i /><i /><i />
      </div>
      <div class="template-copy">
        <strong>{{ item.title }}</strong>
        <small>{{ item.description }}</small>
      </div>
    </button>
  </div>
</template>

<style scoped>
.template-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.template-option{
  position:relative;display:grid;grid-template-columns:82px 1fr;min-height:86px;padding:10px;
  align-items:center;gap:11px;border:1px solid var(--admin-border);border-radius:8px;
  background:rgb(var(--v-theme-surface));color:inherit;text-align:left;cursor:pointer;
  transition:border-color .18s ease,background .18s ease,box-shadow .18s ease;
}
.template-option:hover{border-color:rgba(var(--v-theme-primary),.3);background:rgba(var(--v-theme-primary),.025)}
.template-option.active{border-color:rgb(var(--v-theme-primary));background:rgba(var(--v-theme-primary),.045);box-shadow:0 0 0 2px rgba(var(--v-theme-primary),.08)}
.template-option.recommended:not(.active){border-color:rgba(var(--v-theme-primary),.22)}
.template-option__badge{
  position:absolute;top:7px;left:7px;z-index:2;padding:1px 6px;border-radius:4px;
  background:rgba(var(--v-theme-primary),.12);color:rgb(var(--v-theme-primary));
  font-size:10px;font-weight:650;line-height:1.4;
}
.template-option__check{
  position:absolute;top:7px;right:7px;display:grid;width:18px;height:18px;place-items:center;
  border:1px solid var(--admin-border);border-radius:50%;background:rgb(var(--v-theme-surface));color:transparent;
}
.template-option.active .template-option__check{border-color:rgb(var(--v-theme-primary));background:rgb(var(--v-theme-primary));color:#fff}
.template-preview{
  position:relative;display:grid;width:82px;height:58px;padding:7px;grid-template-columns:repeat(2,1fr);
  grid-template-rows:repeat(2,1fr);gap:4px;border:1px solid var(--admin-border);border-radius:6px;
  background:rgb(var(--v-theme-background));overflow:hidden;
}
.template-preview>.v-icon{position:absolute;top:50%;left:50%;z-index:2;transform:translate(-50%,-50%);color:rgb(var(--v-theme-primary));opacity:.72}
.template-preview i{border-radius:2px;background:rgba(var(--v-theme-primary),.12)}
.preview-media{grid-template-columns:28px 1fr}
.preview-media i:first-of-type{grid-row:1/3}
.preview-masonry i:first-of-type{grid-row:1/3}
.preview-masonry i:nth-of-type(2){height:15px}
.preview-text{display:flex;justify-content:center;flex-direction:column}
.preview-text i{height:5px}
.preview-standard,.preview-source,.preview-reader,.preview-gallery{grid-template-columns:30px 1fr}
.template-copy{display:grid;min-width:0}
.template-copy strong{color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.template-copy small{margin-top:5px;color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.45}
@media(max-width:640px){.template-grid{grid-template-columns:1fr}}
</style>
