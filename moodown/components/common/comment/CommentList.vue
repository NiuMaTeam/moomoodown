<script setup>
import CommentComposer from './CommentComposer.vue'
import CommentItem from './CommentItem.vue'

const props = defineProps({
  comments: { type: Array, default: () => [] },
  loggedIn: { type: Boolean, default: false },
  allowReply: { type: Boolean, default: true }
})
const emit = defineEmits(['reply', 'like', 'login'])
const replyingTo = ref(null)

const startReply = (comment) => {
  if (!props.allowReply) return
  replyingTo.value = comment
}

const submitReply = (payload) => {
  emit('reply', {
    target: replyingTo.value,
    content: payload?.content ?? '',
    mentions: payload?.mentions ?? [],
    mentionUsers: payload?.mentionUsers ?? []
  })
  replyingTo.value = null
}
</script>

<template>
  <div class="comment-list" :class="{ 'reply-disabled': !allowReply }">
    <CommentItem
      v-for="comment in comments"
      :key="comment.id"
      :comment="comment"
      @reply="startReply"
      @like="emit('like', $event)"
    />
    <VExpandTransition>
      <CommentComposer
        v-if="replyingTo"
        class="inline-reply"
        :replying-to="replyingTo"
        :logged-in="loggedIn"
        compact
        @submit="submitReply"
        @cancel="replyingTo = null"
        @login="emit('login')"
      />
    </VExpandTransition>
  </div>
</template>

<style scoped>
.comment-list{position:relative}.inline-reply{position:sticky;z-index:2;bottom:12px;margin-top:14px;padding:13px;border:1px solid rgba(var(--v-theme-on-surface),.12);border-radius:11px;background:rgba(var(--v-theme-surface),.94);box-shadow:0 12px 28px rgba(3,10,26,.18);backdrop-filter:blur(12px)}
.reply-disabled :deep(.comment-body>footer button:nth-child(2)){display:none}
</style>
