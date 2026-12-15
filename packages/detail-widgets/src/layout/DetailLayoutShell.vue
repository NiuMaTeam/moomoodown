<template>
  <div class="detail-layout-shell"><slot /></div>
</template>

<style scoped>
.detail-layout-shell{display:grid;width:100%;min-width:0;grid-template-columns:minmax(0,1fr) 330px;align-items:start;gap:20px}.detail-layout-shell>:deep(*){min-width:0}@media(max-width:1024px) and (min-width:901px){.detail-layout-shell{grid-template-columns:minmax(0,1fr) 300px;gap:16px}}@media(max-width:900px){.detail-layout-shell{grid-template-columns:1fr}}
</style>
