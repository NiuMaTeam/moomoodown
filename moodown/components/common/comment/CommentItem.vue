<script setup>
import { PhChatCircle, PhHeart, PhSealCheck } from '@phosphor-icons/vue'
import { splitCommentTokens } from '~/utils/textTokens'

const props = defineProps({
  comment: { type: Object, required: true },
  child: { type: Boolean, default: false }
})
const emit = defineEmits(['reply', 'like'])
const showReplies = ref(true)

const tokens = computed(() => splitCommentTokens(props.comment.content, props.comment.mentions))
</script>

<template>
  <article :id="comment.id ? `comment-${comment.id}` : undefined" class="comment-item" :class="{ child }">
    <UserAvatarBadge class="comment-avatar" :user="comment" :avatar="comment.avatar" :name="comment.author" :size="child ? 34 : 42" />
    <div class="comment-body">
      <header>
        <div class="author-line">
          <UserIdentityLine :user="comment" :name="comment.author" size="sm" />
          <VChip v-if="comment.role" size="x-small" color="primary" variant="tonal"><PhSealCheck />{{ comment.role }}</VChip>
          <VChip v-if="comment.pending" size="x-small" color="warning" variant="tonal">审核中</VChip>
        </div>
        <time>{{ comment.createdAt }}</time>
      </header>
      <p class="comment-text"><template v-if="comment.replyTo"><a class="reply-to">@{{ comment.replyTo }}</a> </template><template
        v-for="(token, index) in tokens"
        :key="index"
      ><NuxtLink
        v-if="token.type === 'mention' && token.id"
        class="mention-link"
        :to="`/users/${token.id}`"
      >{{ token.text }}</NuxtLink><NuxtLink
        v-else-if="token.type === 'topic'"
        class="topic-link"
        :to="{ path: '/search', query: { keyword: token.topic } }"
      >{{ token.text }}</NuxtLink><span
        v-else-if="token.type === 'mention'"
        class="mention-link quiet"
      >{{ token.text }}</span><span v-else>{{ token.text }}</span></template></p>
      <footer>
        <button type="button" :class="{ active: comment.liked }" @click="emit('like', comment)">
          <PhHeart :weight="comment.liked ? 'fill' : 'regular'" />{{ comment.likes || '点赞' }}
        </button>
        <button type="button" @click="emit('reply', comment)"><PhChatCircle />回复</button>
        <button v-if="comment.replies?.length" type="button" @click="showReplies = !showReplies">
          {{ showReplies ? '收起回复' : `展开 ${comment.replies.length} 条回复` }}
        </button>
      </footer>
      <div v-if="showReplies && comment.replies?.length" class="reply-list">
        <CommentItem
          v-for="reply in comment.replies"
          :key="reply.id"
          :comment="reply"
          child
          @reply="emit('reply', $event)"
          @like="emit('like', $event)"
        />
      </div>
    </div>
  </article>
</template>

<style scoped>
.comment-item{display:grid;padding:19px 0;grid-template-columns:42px minmax(0,1fr);gap:13px;border-bottom:1px solid rgba(var(--v-theme-on-surface),.1)}
.comment-avatar{border:1px solid rgba(var(--v-theme-on-surface),.08);background:rgba(var(--v-theme-on-surface),.07);color:rgba(var(--v-theme-on-surface),.68);font-size:14px;font-weight:750}
.comment-avatar.has-image{background:transparent;color:inherit}
.comment-avatar :deep(.v-img){width:100%;height:100%}
.comment-body{min-width:0}
.comment-body>header{display:flex;align-items:center;justify-content:space-between;gap:10px}
.author-line{display:flex;min-width:0;align-items:center;gap:7px}
.author-line :deep(strong){overflow:hidden;color:rgb(var(--v-theme-on-surface));font-size:13px;text-overflow:ellipsis;white-space:nowrap}
.author-line :deep(small){padding:2px 5px;border-radius:5px;background:rgba(var(--v-theme-warning),.14);color:rgb(var(--v-theme-warning));font-size:9px}
.author-line :deep(.v-chip__content){gap:3px}
.comment-body time{flex:none;color:rgba(var(--v-theme-on-surface),.42);font-size:10px}
.comment-text{margin:8px 0;color:rgba(var(--v-theme-on-surface),.72);font-size:13px;line-height:1.75;white-space:pre-wrap;overflow-wrap:break-word}
.reply-to,.mention-link{color:rgb(var(--v-theme-primary));font-weight:650;text-decoration:none}
.mention-link.quiet{font-weight:600}
.topic-link{padding:1px 5px;border-radius:5px;background:rgba(14,165,165,.12);color:#0e9f9f;font-weight:600;text-decoration:none}
:global(.v-theme--dark) .topic-link{background:rgba(45,212,191,.16);color:#5eead4}
.comment-body>footer{display:flex;align-items:center;gap:14px}
.comment-body>footer button{display:flex;padding:0;align-items:center;gap:4px;border:0;background:transparent;color:rgba(var(--v-theme-on-surface),.5);cursor:pointer;font-size:10px}
.comment-body>footer button:hover,.comment-body>footer button.active{color:rgb(var(--v-theme-primary))}
.comment-body>footer svg{width:14px;height:14px}
.reply-list{margin-top:12px;padding:0 14px;border-radius:10px;background:rgba(var(--v-theme-on-surface),.03)}
.comment-item.child{padding:14px 0;grid-template-columns:34px minmax(0,1fr)}
.comment-item.child:last-child{border-bottom:0}
.child .comment-text{margin:6px 0;font-size:12px}
@media(max-width:600px){
  .comment-item{padding:16px 0;grid-template-columns:36px minmax(0,1fr);gap:10px}
  .comment-avatar{width:36px!important;height:36px!important}
  .comment-body>header{align-items:flex-start;flex-wrap:wrap;gap:4px}
  .author-line{flex-wrap:wrap;gap:5px}
  .comment-text{font-size:12px}
  .reply-list{margin-left:-46px;padding:0 10px}
  .comment-item.child{grid-template-columns:30px minmax(0,1fr)}
  .child .comment-avatar{width:30px!important;height:30px!important}
}
</style>
