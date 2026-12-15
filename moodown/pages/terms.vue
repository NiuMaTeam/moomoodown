<script setup>
useSeoMeta({ title: '用户协议 - MOODOWN' })

const sections = [
  { title: '协议的接受', paragraphs: ['欢迎使用 MOODOWN。注册、登录或使用本站服务，即表示你已经阅读并同意本协议。若不同意其中任何内容，请停止使用相关服务。'] },
  { title: '账号与安全', paragraphs: ['你应使用真实有效的邮箱完成注册，并妥善保管账号、密码及验证码。因主动泄露或保管不当造成的损失，由账号使用者承担。'] },
  { title: '资源使用', paragraphs: ['本站资源仅可在其授权范围内使用。未经授权，不得转售、公开传播、批量抓取或以其他方式侵犯作者及权利人的合法权益。'] },
  { title: '购买与下载', paragraphs: ['数字资源具有即时交付属性。购买前请确认资源介绍、运行环境和授权范围；资源失效或内容与说明明显不符时，可通过站内反馈申请处理。'] },
  { title: '行为规范', paragraphs: ['不得利用本站发布违法内容、恶意攻击服务、干扰正常运营或侵害他人权益。出现上述行为时，平台有权限制或终止相关服务。'] },
  { title: '协议更新', paragraphs: ['我们可能根据业务和法律要求更新本协议。重大调整会通过站内公告提示，更新后的协议自公布之日起生效。'] }
]
</script>

<template>
  <LegalDocument title="用户协议" description="使用 MOODOWN 服务前，请阅读并了解双方的权利与责任。" :sections="sections" />
</template>
