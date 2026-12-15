import { useApiClient } from '~/composables/useApiClient'

export function useCommentApi() {
  const { request } = useApiClient()

  const fetchComments = (resourceId, params = {}) => request(`/resources/${resourceId}/comments`, {
    unwrap: true,
    query: {
      page: params.page || 1,
      page_size: params.pageSize || params.page_size || 20
    }
  })

  const createComment = (resourceId, body) => request(`/resources/${resourceId}/comments`, {
    method: 'POST',
    auth: true,
    unwrap: true,
    body: {
      content: body.content,
      parent_id: body.parentId || body.parent_id || undefined,
      chapter_id: body.chapterId || body.chapter_id || undefined,
      mentions: Array.isArray(body.mentions) && body.mentions.length ? body.mentions : undefined
    }
  })

  const toggleCommentLike = commentId => request(`/comments/${commentId}/like`, {
    method: 'POST',
    auth: true,
    unwrap: true
  })

  return {
    fetchComments,
    createComment,
    toggleCommentLike
  }
}
