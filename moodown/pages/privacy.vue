<script setup>
useSeoMeta({ title: '隐私政策 - MOODOWN' })

const sections = [
  { title: '信息收集', paragraphs: ['注册和使用服务时，我们会收集邮箱、账号资料、登录设备、访问记录以及完成交易所需的信息。我们仅收集提供服务所必需的数据。'] },
  { title: '信息使用', paragraphs: ['相关信息用于身份验证、账号安全、订单交付、服务通知、问题排查和产品体验优化，不会用于与本站服务无关的目的。'] },
  { title: '信息存储与保护', paragraphs: ['我们采用访问控制、加密传输和日志审计等措施保护数据，并仅在实现业务目的或法律要求的期限内保存。'] },
  { title: '信息共享', paragraphs: ['除完成支付、邮件发送等必要服务，或法律法规另有要求外，我们不会向无关第三方出售或披露你的个人信息。'] },
  { title: '你的权利', paragraphs: ['你可以在个人中心查看和修改账号资料，也可以联系我们申请更正、删除个人信息或注销账号。'] },
  { title: '政策更新', paragraphs: ['隐私政策发生重要变化时，我们会通过站内公告或其他合理方式通知。继续使用服务代表你已了解更新后的内容。'] }
]
</script>

<template>
  <LegalDocument title="隐私政策" description="我们重视你的个人信息，并以清晰、克制的方式说明数据如何被使用。" :sections="sections" />
</template>
