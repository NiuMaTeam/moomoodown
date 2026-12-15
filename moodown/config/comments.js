export const mockComments = Object.freeze([
  {
    id: 'comment-1',
    author: '星河旅人',
    avatar: '',
    level: 6,
    content: '页面整理得很清楚，资源说明和版本信息都能快速找到。请问后续更新后还能继续下载吗？',
    createdAt: '2 小时前',
    likes: 18,
    liked: false,
    replies: [
      {
        id: 'reply-1-1',
        author: 'MOODOWN 管理员',
        avatar: '',
        level: 12,
        role: '作者',
        replyTo: '星河旅人',
        content: '可以，购买记录会长期保留；资源更新后可在个人中心重新下载。',
        createdAt: '1 小时前',
        likes: 9,
        liked: false
      },
      {
        id: 'reply-1-2',
        author: '小熊代码屋',
        avatar: '',
        level: 4,
        replyTo: 'MOODOWN 管理员',
        content: '这个机制不错，希望以后能增加更新日志提醒。',
        createdAt: '45 分钟前',
        likes: 3,
        liked: false
      }
    ]
  },
  {
    id: 'comment-2',
    author: '青空收藏家',
    avatar: '',
    level: 3,
    content: '移动端预览也很舒服，标签和目录信息没有挤在一起。',
    createdAt: '昨天 21:36',
    likes: 12,
    liked: true,
    replies: []
  },
  {
    id: 'comment-3',
    author: '前端摸鱼社',
    avatar: '',
    level: 8,
    content: '已经下载测试过了，压缩包目录完整，安装说明也比较详细。',
    createdAt: '07-30 16:20',
    likes: 7,
    liked: false,
    replies: [
      {
        id: 'reply-3-1',
        author: '像素汽水',
        avatar: '',
        level: 2,
        replyTo: '前端摸鱼社',
        content: '感谢反馈，正准备入手。',
        createdAt: '07-30 17:02',
        likes: 1,
        liked: false
      }
    ]
  }
])
