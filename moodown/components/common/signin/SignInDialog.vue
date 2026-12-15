<script setup>
import { PhCalendarCheck, PhCheckCircle, PhGift, PhTrendUp, PhX } from '@phosphor-icons/vue'

const { signInOpen, closeSignIn } = useSignInDialog()
const { user, isLoggedIn, updateProfile } = useAuthState()
const { openLogin } = useAuthDialog()
const { fetchStatus, checkIn } = useSignInApi()
const { toastSuccess, toastError, toastInfo } = useAppToast()
const loading = ref(false)
const pending = ref(false)
const status = ref(null)
const signedToday = computed(() => Boolean(status.value?.signed_today))
const consecutiveDays = computed(() => Number(status.value?.consecutive_days || 0))
const todayPoints = computed(() => Number(status.value?.today_reward?.total_points ?? status.value?.estimated_points ?? 0))
const todayExperience = computed(() => Number(status.value?.today_reward?.experience ?? status.value?.experience ?? 0))
const growth = computed(() => status.value?.growth_progress || {})
const rewardDays = computed(() => {
  if (Array.isArray(status.value?.reward_schedule) && status.value.reward_schedule.length) {
    return status.value.reward_schedule.map(item => ({
      day: Number(item.day || 0),
      points: Number(item.total_points || 0),
      experience: Number(item.experience || 0),
      done: Boolean(item.completed)
    }))
  }
  const threshold = Math.min(7, Math.max(1, Number(status.value?.consecutive_threshold || 7)))
  const base = Number(status.value?.base_points || 0) + Number(status.value?.membership_points || 0)
  const bonus = Number(status.value?.bonus_points || 0)
  const experience = Number(status.value?.experience || 0)
  return Array.from({ length: 7 }, (_, index) => ({
    day: index + 1,
    points: base + (index + 1 === threshold ? bonus : 0),
    experience,
    done: index + 1 <= consecutiveDays.value
  }))
})

async function loadStatus() {
  if (!isLoggedIn.value) return
  loading.value = true
  try { status.value = await fetchStatus() }
  catch (error) { toastError(error?.message || '签到信息加载失败') }
  finally { loading.value = false }
}

watch(signInOpen, async (open) => {
  if (!open) return
  if (!isLoggedIn.value) { closeSignIn(); openLogin(); return }
  await loadStatus()
})

async function submit() {
  if (signedToday.value || pending.value) return
  pending.value = true
  try {
    const result = await checkIn()
    updateProfile({ points: Number(result?.points ?? user.value?.points ?? 0), level: Number(result?.level ?? user.value?.level ?? 1), levelName: result?.level_name || user.value?.levelName })
    await loadStatus()
    toastSuccess(`签到成功，获得 ${Number(result?.total_points || 0)} 积分`)
  } catch (error) {
    if (error?.code === 42273) { toastInfo('今日奖励已经领取过了'); await loadStatus() }
    else toastError(error?.message || '签到失败，请稍后重试')
  } finally { pending.value = false }
}
</script>

<template>
  <VDialog v-model="signInOpen" max-width="420" scrollable>
    <VCard class="signin-dialog" rounded="xl" elevation="16">
      <header class="signin-hero">
        <VBtn class="close-btn" icon variant="text" size="small" aria-label="关闭" @click="closeSignIn"><PhX /></VBtn>
        <PhCalendarCheck :size="38" weight="duotone" />
        <h2>{{ signedToday ? '今日已签到' : '签到领奖励' }}</h2>
        <p>{{ signedToday ? '明天记得再来' : `今日可领取 ${todayPoints} 积分和 ${todayExperience} 经验` }}</p>
      </header>
      <div v-if="loading && !status" class="signin-loading"><VProgressCircular indeterminate color="primary" /></div>
      <div v-else class="signin-body">
        <section class="user-row">
          <VAvatar size="28" color="primary"><VImg v-if="user?.avatar" :src="user.avatar" cover /><span v-else>{{ (user?.name || 'U').slice(0, 1) }}</span></VAvatar>
          <UserIdentityLine :user="user" :name="user?.name" size="sm" /><span>连续签到 <b>{{ consecutiveDays }}</b> 天</span>
        </section>
        <section class="asset-grid">
          <div><small>我的积分</small><strong>{{ Number(user?.points || 0) }}</strong></div>
          <VMenu open-on-hover location="bottom end" :offset="8" :open-delay="80" :close-delay="100">
            <template #activator="{ props }">
              <div v-bind="props" class="level-asset" tabindex="0">
                <small>我的等级 <i>悬浮查看经验</i></small><strong>LV.{{ Number(growth.level || user?.level || 1) }}</strong>
              </div>
            </template>
            <VCard class="level-popover" rounded="lg" elevation="10">
              <div class="level-popover__head"><span>LV.{{ growth.level || user?.level || 1 }} {{ growth.level_name || user?.levelName }}</span><b v-if="!growth.is_max_level">下一等级 LV.{{ growth.next_level }}</b><b v-else>已达最高等级</b></div>
              <VProgressLinear :model-value="Number(growth.progress_percent || 0)" color="primary" height="7" rounded />
              <div class="level-popover__meta">
                <span>{{ Number(growth.experience || 0) }} 经验</span>
                <span v-if="!growth.is_max_level">还需 {{ Number(growth.remaining_experience || 0) }}</span>
                <span v-else>100%</span>
              </div>
            </VCard>
          </VMenu>
        </section>
        <button class="today-card" type="button" :class="{ done: signedToday }" :disabled="signedToday || pending" @click="submit">
          <span class="today-title"><PhGift weight="duotone" />每日签到奖励</span>
          <strong><PhCalendarCheck />{{ signedToday ? '今日已签到' : (pending ? '领取中…' : '立即领取') }}</strong>
          <span class="reward-pills"><i>积分 +{{ todayPoints }}</i><i><PhTrendUp />经验 +{{ todayExperience }}</i></span>
        </button>
        <section class="weekly">
          <h3><PhGift weight="duotone" />连续签到奖励</h3>
          <div class="weekly-grid">
            <div v-for="item in rewardDays" :key="item.day" class="reward-day" :class="{ done: item.done }">
              <span>+{{ item.points }}</span><span><PhTrendUp />+{{ item.experience }}</span>
              <small><PhCheckCircle v-if="item.done" weight="fill" />第{{ item.day }}天</small>
            </div>
          </div>
        </section>
      </div>
    </VCard>
  </VDialog>
</template>

<style scoped lang="scss">
.signin-dialog{overflow:hidden;background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.signin-hero{position:relative;display:grid;min-height:128px;padding:20px;place-items:center;align-content:center;background:radial-gradient(circle at 10% 0,rgba(255,255,255,.32) 0 58px,transparent 59px),radial-gradient(circle at 95% 5%,rgba(255,255,255,.3) 0 68px,transparent 69px),#dceeff;color:#3195f5}.signin-hero h2{margin:6px 0 0;font-size:18px}.signin-hero p{margin:3px 0 0;color:#6ba6dc;font-size:11px}.close-btn{position:absolute!important;top:8px;right:8px}.signin-loading{display:grid;min-height:310px;place-items:center}.signin-body{display:grid;padding:14px 16px 18px;gap:14px}.user-row{display:flex;align-items:center;gap:8px;font-size:12px}.user-row strong{font-weight:600}.user-row>span{margin-left:auto;color:rgba(var(--v-theme-on-surface),.65)}.user-row b{color:#2d91ef}.asset-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}.asset-grid>div{display:grid;min-height:66px;padding:10px;align-content:center;gap:6px;border-radius:10px;background:rgba(var(--v-theme-on-surface),.045)}.asset-grid small{color:rgba(var(--v-theme-on-surface),.55);font-size:11px}.asset-grid strong{font-size:17px}.today-card{display:grid;width:100%;padding:13px;border:0;border-radius:11px;background:rgba(var(--v-theme-on-surface),.025);box-shadow:0 3px 14px rgba(30,70,120,.07);color:inherit;text-align:left;cursor:pointer;grid-template-columns:1fr auto;gap:10px}.today-card>strong{display:flex;align-items:center;gap:4px;color:#3195f5;font-size:12px}.today-title{display:flex;align-items:center;gap:6px;font-size:12px}.today-title svg,.weekly h3 svg{color:#ff5684}.reward-pills{display:flex;grid-column:1/-1;gap:6px}.reward-pills i{display:flex;padding:3px 8px;align-items:center;gap:3px;border-radius:999px;background:#dcfbe7;color:#14a54d;font-size:10px;font-style:normal}.reward-pills i+i{background:#fbe6ff;color:#e543d5}.today-card:disabled{cursor:default}.weekly h3{display:flex;margin:0 0 10px;align-items:center;gap:6px;font-size:12px;font-weight:600}.weekly-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px}.reward-day{display:grid;min-width:0;gap:2px;text-align:center}.reward-day>span{display:flex;height:34px;align-items:center;justify-content:center;border-radius:5px;background:#daf7e3;color:#0aa345;font-size:9px;font-weight:650}.reward-day>span:nth-child(2){background:#fae1fb;color:#e13eda}.reward-day small{display:flex;margin-top:3px;align-items:center;justify-content:center;gap:2px;color:rgba(var(--v-theme-on-surface),.48);font-size:9px;white-space:nowrap}.reward-day.done small{color:#278cf0}.reward-day small svg{width:11px;height:11px}@media(max-width:450px){.signin-dialog{margin:8px}.signin-body{padding:13px 12px 16px}.weekly-grid{gap:2px}.reward-day>span{font-size:8px}}
.signin-hero{overflow:hidden;background-size:115% 115%,120% 120%,auto!important;animation:signin-bg-float 7s ease-in-out infinite alternate}.signin-hero>*{position:relative;z-index:1}@keyframes signin-bg-float{0%{background-position:-5px -4px,calc(100% + 8px) -6px,0 0}100%{background-position:18px 10px,calc(100% - 16px) 12px,0 0}}@media(prefers-reduced-motion:reduce){.signin-hero{animation:none}}
.level-asset{cursor:help}.level-asset small{display:flex;align-items:center;justify-content:space-between;gap:6px}.level-asset i{color:#3995ee;font-size:9px;font-style:normal}.level-popover{width:260px;padding:14px;border:1px solid rgba(var(--v-theme-on-surface),.1);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.level-popover__head,.level-popover__meta{display:flex;align-items:center;justify-content:space-between;gap:10px}.level-popover__head{margin-bottom:11px;font-size:12px;font-weight:700}.level-popover__head b{color:rgba(var(--v-theme-on-surface),.55);font-size:10px}.level-popover__meta{margin-top:7px;color:rgba(var(--v-theme-on-surface),.58);font-size:10px}
.close-btn{transition:transform .28s cubic-bezier(.2,.8,.2,1),background-color .2s ease,color .2s ease}.close-btn:hover{transform:rotate(90deg) scale(1.08);background:rgba(49,149,245,.12);color:#1888ef}.close-btn:active{transform:rotate(90deg) scale(.9)}@media(prefers-reduced-motion:reduce){.close-btn{transition:none}.close-btn:hover,.close-btn:active{transform:none}}
.user-row{gap:4px}
:global(html.moodown-dark) .signin-hero{background:radial-gradient(circle at 10% 0,rgba(96,165,250,.13) 0 58px,transparent 59px),radial-gradient(circle at 95% 5%,rgba(56,189,248,.11) 0 68px,transparent 69px),linear-gradient(135deg,#17283d,#132131 58%,#182637)!important;color:#78b9ff}
:global(html.moodown-dark) .signin-hero h2{color:#d9ebff}
:global(html.moodown-dark) .signin-hero p{color:#91b9df}
:global(html.moodown-dark) .signin-hero .close-btn{color:#a9c9e9}
</style>
