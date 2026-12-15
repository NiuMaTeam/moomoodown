<script setup>
import {
  PhBell,
  PhCrown,
  PhFire,
  PhHeart,
  PhNote,
  PhPackage,
  PhSignOut,
  PhUserCircle
} from '@phosphor-icons/vue'

const props = defineProps({ user: { type: Object, required: true } })
const emit = defineEmits(['logout'])

const { checkIn, fetchStatus } = useSignInApi()
const { fetchOverview } = useUserApi()
const { fetchUnreadCount } = useNotificationApi()
const { updateProfile } = useAuthState()
const { openSignIn } = useSignInDialog()
const { openVip } = useVipDialog()

const signedToday = ref(false)
const pending = ref(false)
const { toastSuccess, toastError, toastInfo } = useAppToast()
const loadingStatus = ref(false)
const counts = ref({ purchases: 0, favorites: 0, downloads: 0 })
const unreadCount = ref(0)

const loadStatus = async () => {
  if (loadingStatus.value) return
  loadingStatus.value = true
  try {
    const [status, overview, unread] = await Promise.all([
      fetchStatus().catch(() => null),
      fetchOverview().catch(() => null),
      fetchUnreadCount().catch(() => null)
    ])
    if (status) signedToday.value = Boolean(status.signed_today)
    if (overview?.stats) {
      counts.value = {
        purchases: Number(overview.stats.purchases || 0),
        favorites: Number(overview.stats.favorites || 0),
        downloads: Number(overview.stats.downloads || 0)
      }
    }
    if (overview?.user) updateProfile(overview.user)
    unreadCount.value = Number(unread?.unread_count ?? overview?.unread_notifications ?? 0)
  } catch {
    // 悬停卡片状态失败时保持可点
  } finally {
    loadingStatus.value = false
  }
}

onMounted(loadStatus)

const onCheckIn = async () => {
  openSignIn()
  return
  if (pending.value) return
  if (signedToday.value) {
    await navigateTo('/user/check-in')
    return
  }

  pending.value = true
  try {
    const result = await checkIn()
    signedToday.value = true
    updateProfile({
      points: Number(result?.points ?? props.user.points ?? 0),
      level: Number(result?.level ?? props.user.level ?? 1),
      levelName: result?.level_name || props.user.levelName
    })
    toastSuccess(`签到成功，获得 ${Number(result?.total_points || 0)} 积分`)
  } catch (error) {
    if (error?.code === 42273) {
      signedToday.value = true
      toastInfo('今日奖励已经领取过了')
    } else {
      toastError(error?.message || '签到失败，请稍后重试')
    }
  } finally {
    pending.value = false
  }
}
</script>

<template>
  <VCard class="hover-user-card" rounded="xl" elevation="12">
    <div class="hover-user-head">
      <VAvatar size="45" color="primary">
        <img v-if="user.avatar" class="user-avatar-image" :src="user.avatar" alt="">
        <span v-else>{{ user.name.slice(0, 1).toUpperCase() }}</span>
      </VAvatar>
      <div>
        <UserIdentityLine :user="user" :name="user.name" />
        <span>{{ user.bio || '这家伙很懒，什么都没有写…' }}</span>
      </div>
      <VBtn to="/user/messages" icon size="small" variant="tonal" aria-label="消息通知" class="bell-btn">
        <PhBell />
        <small v-if="unreadCount">{{ unreadCount > 99 ? '99+' : unreadCount }}</small>
      </VBtn>
    </div>

    <button class="vip-banner" type="button" @click="openVip">
      <PhCrown weight="fill" />
      <strong>{{ user.vip || '开通会员' }}</strong>
      <span>{{ user.vip ? '续费 / 升级' : '尊享会员权益' }}</span>
    </button>

    <button
      v-ripple
      class="signin-button"
      :class="{ done: signedToday }"
      type="button"
      :disabled="pending"
      @click="onCheckIn"
    >
      <PhNote weight="duotone" />
      {{ signedToday ? '今日已签到 · 查看日历' : '签到领取今日奖励' }}
    </button>

    <div class="hover-assets">
      <NuxtLink to="/user">
        <span>余额</span><strong>¥ {{ Number(user.balance || 0).toFixed(2) }}</strong>
      </NuxtLink>
      <NuxtLink to="/user">
        <span>积分</span><strong>{{ user.points }}</strong>
      </NuxtLink>
    </div>

    <div class="hover-counts">
      <span><PhPackage />{{ counts.purchases }}</span>
      <span><PhHeart />{{ counts.favorites }}</span>
      <span><PhFire />{{ counts.downloads }}</span>
    </div>

    <div class="hover-actions">
      <NuxtLink to="/user"><i><PhUserCircle /></i><span>用户中心</span></NuxtLink>
      <button type="button" @click="openSignIn"><i class="orange"><PhNote /></i><span>每日签到</span></button>
      <NuxtLink to="/user/messages"><i class="green"><PhBell /></i><span>站内信</span></NuxtLink>
      <button type="button" @click="emit('logout')"><i class="red"><PhSignOut /></i><span>退出登录</span></button>
    </div>

  </VCard>
</template>

<style scoped lang="scss">
.user-avatar-image{display:block;width:100%;height:100%;object-fit:cover}
.hover-user-card{width:300px;padding:14px;border:1px solid #e2e7ee;background:rgba(255,255,255,.97);box-shadow:0 18px 48px rgba(30,43,62,.18)!important}.hover-user-head{display:grid;grid-template-columns:45px minmax(0,1fr) 34px;align-items:center;gap:10px}.hover-user-head>div{display:grid;min-width:0;gap:3px}.hover-user-head strong{overflow:hidden;font-size:13px;text-overflow:ellipsis;white-space:nowrap}.hover-user-head strong small{padding:2px 5px;border-radius:7px;background:#f1aa67;color:#fff;font-size:8px}.hover-user-head span{overflow:hidden;color:#929aa5;font-size:10px;text-overflow:ellipsis;white-space:nowrap}.bell-btn{position:relative}.bell-btn small{position:absolute;top:-4px;right:-4px;display:grid;min-width:14px;height:14px;padding:0 3px;place-items:center;border-radius:999px;background:#ff6d71;color:#fff;font-size:8px}.vip-banner{display:flex;width:100%;height:38px;margin-top:13px;padding:0 13px;align-items:center;gap:7px;border:0;border-radius:7px;background:linear-gradient(100deg,#34363b,#505158);color:#ffd08a;cursor:pointer}.vip-banner strong{font-size:12px}.vip-banner span{margin-left:auto;color:#f4f4f4;font-size:10px}.signin-button{display:flex;width:100%;height:34px;margin-top:9px;align-items:center;justify-content:center;gap:6px;border:0;border-radius:7px;background:#fff0e7;color:#f47b35;cursor:pointer;font-size:11px;font-weight:650}.signin-button.done{background:#eef7ff;color:#3b82f6}.signin-button:disabled{opacity:.7;cursor:wait}.hover-assets{display:grid;margin-top:9px;grid-template-columns:1fr 1fr}.hover-assets a{display:grid;padding:7px;gap:4px}.hover-assets a+a{border-left:1px solid #eceff3}.hover-assets span{color:#9199a3;font-size:10px}.hover-assets strong{color:#3b82f6;font-size:14px}.hover-assets a:last-child strong{color:#f07824}.hover-counts{display:grid;margin:5px 0 12px;grid-template-columns:repeat(3,1fr);gap:5px}.hover-counts span{display:flex;height:23px;align-items:center;justify-content:center;gap:4px;border-radius:5px;background:#ecf5ff;color:#458ce6;font-size:10px}.hover-counts span:nth-child(2){background:#ecfaef;color:#25a35c}.hover-counts span:nth-child(3){background:#fff0f3;color:#f05273}.hover-actions{display:grid;padding-top:11px;grid-template-columns:repeat(4,1fr);border-top:1px solid #edf0f4}.hover-actions a,.hover-actions button{display:grid;padding:0;border:0;place-items:center;gap:6px;background:transparent;color:#576170;cursor:pointer;font-size:9px}.hover-actions i{display:grid;width:35px;height:35px;place-items:center;border-radius:50%;background:#eaf4ff;color:#3b82f6;font-style:normal}.hover-actions i.orange{background:#fff0e7;color:#f47b35}.hover-actions i.green{background:#eaf9ee;color:#20a355}.hover-actions i.red{background:#fff0f1;color:#e95462}.hover-actions svg{width:17px;height:17px}
</style>
