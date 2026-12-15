<script setup>
import { PhArrowRight, PhCheck, PhCoins, PhCrown } from '@phosphor-icons/vue'

defineProps({ user: { type: Object, required: true } })
const { openVip } = useVipDialog()
const { fetchLevels } = useMembershipApi()

const levels = ref([])
onMounted(async () => {
  try {
    const data = await fetchLevels()
    levels.value = Array.isArray(data) ? data : []
  } catch {
    levels.value = []
  }
})

const levelBenefits = level => Array.isArray(level?.benefits)
  ? level.benefits.filter(item => typeof item === 'string' && item.trim())
  : []
</script>

<template>
  <section class="membership-area">
    <VCard class="member-status" rounded="lg" elevation="0">
      <VAvatar color="primary" size="48">
        <img v-if="user.avatar" class="member-avatar-image" :src="user.avatar" alt="">
        <span v-else>{{ (user.name || 'U').slice(0, 1).toUpperCase() }}</span>
      </VAvatar>
      <div>
        <UserIdentityLine :user="user" :name="user.name" />
        <span>{{ user.bio || '这家伙很懒，什么都没有写…' }}</span>
      </div>
      <div class="status-copy">
        <span>当前会员状态</span>
        <strong>{{ user.vip ? `${user.vip}` : '未开通会员' }}</strong>
        <small>{{ user.membershipExpiresAt ? `有效期至 ${user.membershipExpiresAt}` : '升级会员，享受下载和阅读权益' }}</small>
      </div>
      <PhCrown class="status-crown" weight="duotone" />
    </VCard>

    <div class="membership-plans">
      <VCard
        v-for="level in levels"
        :key="level.id"
        class="plan-card"
        :style="{ '--plan-color': level.color || '#64748b' }"
        rounded="lg"
        elevation="0"
      >
        <img v-if="level.icon_url" class="plan-watermark" :src="level.icon_url" alt="" aria-hidden="true">
        <span class="plan-emblem">
          <img v-if="level.icon_url" :src="level.icon_url" :alt="level.name">
          <PhCrown v-else weight="fill" />
        </span>
        <h3>{{ level.name }}</h3>
        <span>尊享专属特权</span>
        <ul>
          <li v-for="item in levelBenefits(level)" :key="item"><PhCheck />{{ item }}</li>
          <li v-if="!levelBenefits(level).length"><PhCheck />开通后享受会员专属权益</li>
        </ul>
        <VBtn :style="{ background: level.color || '#64748b', color: '#fff' }" rounded="pill" @click="openVip">
          开通{{ level.name }} <PhArrowRight />
        </VBtn>
      </VCard>
    </div>

    <VCard class="points-exchange" rounded="lg" elevation="0">
      <div><PhCoins weight="duotone" /><strong>积分兑换会员</strong><span>当前积分 {{ user.points }}</span></div>
      <VBtn color="warning" variant="tonal" @click="openVip">立即开通 <PhArrowRight /></VBtn>
    </VCard>
  </section>
</template>

<style scoped lang="scss">
.member-avatar-image{display:block;width:100%;height:100%;object-fit:cover}
.membership-area{display:grid;gap:14px;font-size:13px}.member-status{position:relative;display:grid;min-height:104px;padding:18px 24px;grid-template-columns:48px 210px 1fr;align-items:center;gap:14px;overflow:hidden;border:1px solid #e3e8ee;background:rgba(255,255,255,.94)}.member-status>div{display:grid;gap:6px}.member-status>div strong{font-size:14px}.member-status>div strong small{padding:2px 6px;border-radius:6px;background:#efa765;color:#fff;font-size:10px}.member-status>div span,.member-status>div small{color:#838e9c;font-size:11px;line-height:1.5}.status-copy{padding-left:24px;border-left:1px solid #edf0f4}.status-copy strong{color:#ff6075!important;font-size:19px!important}.status-crown{position:absolute;right:-25px;width:130px;height:130px;color:#fff0e7}.membership-plans{display:grid;grid-template-columns:1fr 1fr;gap:14px}.plan-card{position:relative;min-height:318px;padding:29px;overflow:hidden;text-align:center}.plan-card::after{position:absolute;right:-35px;bottom:-55px;width:170px;height:170px;border:30px solid currentColor;border-radius:50%;content:"";opacity:.05}.plan-emblem{position:relative;display:grid!important;width:64px;height:64px;margin:0 auto;place-items:center;border-radius:22px;transform:rotate(-3deg);box-shadow:0 12px 25px rgba(56,43,99,.18)}.plan-emblem::before{position:absolute;inset:5px;border:1px solid rgba(255,255,255,.5);border-radius:17px;content:""}.plan-emblem svg{position:relative;width:34px;height:34px;color:#fff;filter:drop-shadow(0 4px 5px rgba(34,25,74,.2))}.gold-emblem{background:linear-gradient(145deg,#ffd777,#e9a938)}.diamond-emblem{background:linear-gradient(145deg,#aaa3ff 0%,#7469e8 48%,#5145b9 100%);box-shadow:0 13px 28px rgba(91,77,196,.3)}.diamond-emblem::after{position:absolute;right:-5px;bottom:-4px;width:18px;height:18px;border:3px solid rgba(255,255,255,.8);border-radius:50%;content:"";box-shadow:0 0 0 4px rgba(134,121,239,.18)}.plan-card h3{margin:13px 0 4px;font-size:19px}.plan-card>span:not(.plan-emblem){font-size:12px}.plan-card ul{display:grid;width:max-content;margin:22px auto;padding:0;gap:10px;list-style:none;text-align:left}.plan-card li{display:flex;align-items:center;gap:7px;font-size:12px;line-height:1.4}.plan-card li svg{width:14px}.plan-card :deep(.v-btn__content){gap:5px;font-size:12px}.plan-card.gold{border:1px solid #f1c57f;background:linear-gradient(145deg,#fffaf0,#fff3df);color:#b87310}.plan-card.diamond{border:1px solid #b8b7f5;background:linear-gradient(145deg,#fafaff,#eeeeff);color:#5d55ce}.points-exchange{display:flex;min-height:64px;padding:0 18px;align-items:center;justify-content:space-between;border:1px solid #e5e9ef}.points-exchange>div{display:flex;align-items:center;gap:8px}.points-exchange>div svg{color:#f28b25}.points-exchange strong{font-size:13px}.points-exchange span{color:#838e9c;font-size:11px}.points-exchange :deep(.v-btn__content){gap:4px;font-size:12px}@media(max-width:650px){.member-status{grid-template-columns:44px 1fr;padding:14px}.status-copy{grid-column:1/-1;padding:12px 0 0;border-top:1px solid #edf0f4;border-left:0}.membership-plans{grid-template-columns:1fr}.plan-card{min-height:292px}}
.plan-card{border:1px solid color-mix(in srgb,var(--plan-color) 28%,transparent);background:linear-gradient(145deg,rgb(var(--v-theme-surface)),color-mix(in srgb,var(--plan-color) 12%,rgb(var(--v-theme-surface))));color:var(--plan-color)}.plan-card::after{display:none}.plan-watermark{position:absolute;right:-24px;bottom:-26px;width:170px;height:170px;object-fit:contain;opacity:.13;filter:saturate(.86);pointer-events:none;user-select:none}.plan-emblem{background:color-mix(in srgb,var(--plan-color) 88%,#fff)}.plan-emblem img{position:relative;width:100%;height:100%;object-fit:contain}.plan-card>h3,.plan-card>span,.plan-card>ul,.plan-card>.v-btn{position:relative;z-index:1}
</style>
