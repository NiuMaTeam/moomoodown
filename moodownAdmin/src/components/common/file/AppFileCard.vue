<script setup>
import { FILE_STATUS_META, FILE_TYPE_LABEL, fileTypeIcon, isAudioFile, isImageFile, isVideoFile } from '@/utils/files'

const props = defineProps({
  file: { type: Object, required: true },
  selected: Boolean,
  selectable: Boolean,
  showActions: { type: Boolean, default: true },
})

defineEmits(['preview', 'select', 'copy', 'delete'])

const mediaUrl = computed(() => props.file?.url || '')
const isImage = computed(() => isImageFile(props.file) && !!mediaUrl.value)
const isVideo = computed(() => isVideoFile(props.file) && !!mediaUrl.value)
const isAudio = computed(() => isAudioFile(props.file))
const status = computed(() => FILE_STATUS_META[props.file?.status] || FILE_STATUS_META[1])
const typeTone = computed(() => {
  const t = props.file?.file_type
  if (t === 'image') return 'tone-image'
  if (t === 'video') return 'tone-video'
  if (t === 'audio') return 'tone-audio'
  if (t === 'document') return 'tone-doc'
  if (t === 'archive') return 'tone-archive'
  return 'tone-other'
})
const displayName = computed(() => props.file?.original_name || props.file?.file_name || '未命名文件')
const extLabel = computed(() => String(props.file?.extension || '').toUpperCase() || 'FILE')
</script>

<template>
  <article
    class="file-card"
    :class="[{ selected, selectable, disabled: Number(file.status) === 2 }, typeTone]"
    @click="selectable && $emit('select', file)"
  >
    <div
      class="file-card__media"
      :class="{ zoomable: !selectable }"
      @click="!selectable && $emit('preview', file)"
    >
      <img v-if="isImage" :src="mediaUrl" :alt="displayName" loading="lazy">
      <video v-else-if="isVideo" :src="mediaUrl" muted preload="metadata" />
      <div v-else class="file-card__placeholder">
        <span class="file-card__glyph">
          <VIcon :icon="fileTypeIcon(file)" size="26" />
        </span>
        <em>{{ extLabel }}</em>
      </div>

      <div class="file-card__shade" />

      <div class="file-card__badges">
        <span class="file-card__type">{{ FILE_TYPE_LABEL[file.file_type] || file.file_type }}</span>
        <span v-if="isVideo" class="file-card__play"><VIcon icon="mdi-play" size="14" /></span>
        <span v-else-if="isAudio" class="file-card__play"><VIcon icon="mdi-music-note" size="13" /></span>
      </div>

      <span v-if="selectable" class="file-card__check">
        <VIcon :icon="selected ? 'mdi-checkbox-marked-circle' : 'mdi-checkbox-blank-circle-outline'" size="20" />
      </span>

      <button
        v-if="selectable"
        type="button"
        class="file-card__peek"
        title="预览"
        @click.stop="$emit('preview', file)"
      >
        <VIcon icon="mdi-eye-outline" size="15" />
      </button>

      <div v-if="showActions && !selectable" class="file-card__hover-actions" @click.stop>
        <button type="button" title="预览" @click="$emit('preview', file)"><VIcon icon="mdi-eye-outline" size="16" /></button>
        <button type="button" title="复制链接" @click="$emit('copy', file)"><VIcon icon="mdi-link-variant" size="16" /></button>
        <button
          v-if="Number(file.status) !== 2"
          type="button"
          class="danger"
          title="删除"
          @click="$emit('delete', file)"
        >
          <VIcon icon="mdi-delete-outline" size="16" />
        </button>
      </div>
    </div>

    <div class="file-card__body">
      <strong :title="displayName">{{ displayName }}</strong>
      <div class="file-card__meta">
        <span>{{ file.file_size_text || '—' }}</span>
        <i />
        <span>{{ file.created_at || '—' }}</span>
      </div>
      <div class="file-card__foot">
        <span class="file-card__status" :data-color="status.color">{{ status.title }}</span>
        <code v-if="file.disk">{{ file.disk }}</code>
      </div>
    </div>
  </article>
</template>

<style scoped>
.file-card{
  --card-accent: rgba(var(--v-theme-primary), .55);
  display:flex;flex-direction:column;min-width:0;overflow:hidden;
  border:1px solid var(--admin-border);border-radius:12px;
  background:rgb(var(--v-theme-surface));
  transition:border-color .18s ease,box-shadow .18s ease,transform .18s ease
}
.file-card.tone-image{--card-accent:#3b82f6}
.file-card.tone-video{--card-accent:#0ea5e9}
.file-card.tone-audio{--card-accent:#14b8a6}
.file-card.tone-doc{--card-accent:#64748b}
.file-card.tone-archive{--card-accent:#f59e0b}
.file-card.tone-other{--card-accent:#94a3b8}
.file-card.selectable{cursor:pointer}
.file-card:hover{
  border-color:color-mix(in srgb, var(--card-accent) 55%, var(--admin-border));
  box-shadow:0 8px 22px rgba(25,33,61,.06);
  transform:translateY(-2px)
}
.file-card.selected{
  border-color:rgb(var(--v-theme-primary));
  box-shadow:0 0 0 1px rgba(var(--v-theme-primary),.28),0 8px 20px rgba(25,33,61,.06)
}
.file-card.disabled{opacity:.7;filter:grayscale(.15)}

.file-card__media{
  position:relative;aspect-ratio:5/4;overflow:hidden;
  background:
    linear-gradient(145deg, rgba(120,130,157,.06), transparent 55%),
    rgb(var(--v-theme-background))
}
.file-card__media.zoomable{cursor:zoom-in}
.file-card__media img,.file-card__media video{
  width:100%;height:100%;object-fit:cover;display:block;
  transition:transform .35s cubic-bezier(.2,.8,.2,1)
}
.file-card:hover .file-card__media img,
.file-card:hover .file-card__media video{transform:scale(1.04)}

.file-card__placeholder{
  display:grid;width:100%;height:100%;place-items:center;gap:8px;color:var(--admin-muted);
  background:
    radial-gradient(circle at 30% 25%, color-mix(in srgb, var(--card-accent) 18%, transparent), transparent 55%),
    linear-gradient(160deg, rgba(120,130,157,.05), transparent)
}
.file-card__glyph{
  display:grid;width:44px;height:44px;place-items:center;border-radius:12px;
  background:color-mix(in srgb, var(--card-accent) 14%, rgb(var(--v-theme-surface)));
  color:var(--card-accent);box-shadow:inset 0 0 0 1px color-mix(in srgb, var(--card-accent) 22%, transparent)
}
.file-card__placeholder em{
  font-style:normal;font-size:10px;font-weight:650;letter-spacing:.04em;color:var(--admin-muted)
}

.file-card__shade{
  position:absolute;inset:0;pointer-events:none;
  background:linear-gradient(180deg, transparent 55%, rgba(7,20,55,.28));
  opacity:.85
}
.file-card__badges{position:absolute;left:8px;bottom:8px;display:flex;align-items:center;gap:6px;z-index:1}
.file-card__type{
  padding:3px 8px;border-radius:6px;background:rgba(7,20,55,.55);color:#fff;
  font-size:10px;font-weight:550;line-height:1.3;backdrop-filter:blur(6px)
}
.file-card__play{
  display:grid;width:22px;height:22px;place-items:center;border-radius:999px;
  background:rgba(255,255,255,.92);color:#071437
}

.file-card__check{
  position:absolute;top:8px;right:8px;z-index:2;color:#fff;
  filter:drop-shadow(0 1px 2px rgba(0,0,0,.35))
}
.file-card.selected .file-card__check{color:rgb(var(--v-theme-primary));filter:none}

.file-card__peek,.file-card__hover-actions button{
  display:grid;place-items:center;border:0;border-radius:8px;cursor:pointer;
  background:rgba(255,255,255,.92);color:#071437;
  box-shadow:0 2px 8px rgba(0,0,0,.12);transition:transform .14s ease,background .14s ease
}
.file-card__peek{
  position:absolute;left:8px;top:8px;width:28px;height:28px;z-index:2;
  opacity:0;transform:translateY(2px)
}
.file-card:hover .file-card__peek{opacity:1;transform:none}
.file-card__peek:hover,.file-card__hover-actions button:hover{background:#fff;transform:translateY(-1px)}
.file-card__hover-actions button.danger:hover{color:rgb(var(--v-theme-error))}

.file-card__hover-actions{
  position:absolute;top:8px;right:8px;z-index:2;display:flex;gap:5px;
  opacity:0;transform:translateY(4px);transition:opacity .16s ease,transform .16s ease
}
.file-card:hover .file-card__hover-actions{opacity:1;transform:none}
.file-card__hover-actions button{width:28px;height:28px}

.file-card__body{display:grid;gap:5px;padding:11px 12px 12px}
.file-card__body strong{
  overflow:hidden;color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:650;
  text-overflow:ellipsis;white-space:nowrap;line-height:1.35
}
.file-card__meta{display:flex;align-items:center;gap:6px;min-width:0;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.file-card__meta span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.file-card__meta i{width:3px;height:3px;border-radius:50%;background:var(--admin-border);flex:none}
.file-card__foot{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:2px}
.file-card__status{
  padding:2px 7px;border-radius:999px;font-size:10px;font-weight:550;
  background:rgba(120,130,157,.1);color:var(--admin-muted)
}
.file-card__status[data-color="success"]{background:rgba(var(--v-theme-success),.12);color:rgb(var(--v-theme-success))}
.file-card__status[data-color="warning"]{background:rgba(var(--v-theme-warning),.14);color:rgb(var(--v-theme-warning))}
.file-card__status[data-color="error"]{background:rgba(var(--v-theme-error),.12);color:rgb(var(--v-theme-error))}
.file-card__foot code{
  padding:2px 6px;border-radius:5px;background:rgb(var(--v-theme-background));
  color:var(--admin-muted);font-family:inherit;font-size:10px
}

@media (hover:none){
  .file-card__hover-actions,.file-card__peek{opacity:1;transform:none}
}
</style>
