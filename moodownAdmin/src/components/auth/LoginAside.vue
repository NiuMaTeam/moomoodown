<script setup>
import AppBrand from '@/components/app/AppBrand.vue'
import loginIllustration from '@/assets/illustrations/login.svg'
</script>

<template>
  <aside class="login-aside">
    <AppBrand class="aside-brand" />

    <div class="illustration-wrap">
      <img :src="loginIllustration" alt="MOODOWN Admin">
    </div>

    <div class="aside-copy">
      <h1>&#19987;&#27880;&#20110;&#29992;&#25143;&#20307;&#39564;&#30340;&#25968;&#23383;&#36164;&#28304;&#31649;&#29702;&#31995;&#32479;</h1>
      <p>&#28165;&#26224;&#30340;&#30028;&#38754;&#65292;&#35753;&#20869;&#23481;&#12289;&#35746;&#21333;&#19982;&#29992;&#25143;&#31649;&#29702;&#26356;&#39640;&#25928;&#12290;</p>
    </div>

    <div class="decor circle-outline" />
    <div class="decor square-rotated" />
    <div class="decor circle-small" />
    <div class="decor bubble" />
    <div class="decor square-bottom" />
    <div class="decor dot dot-one" />
    <div class="decor dot dot-two" />
    <div class="decor theme-orb" />
    <div class="squares-group">
      <i class="square square-blue" />
      <i class="square square-soft" />
      <i class="square square-strong" />
    </div>
  </aside>
</template>

<style scoped>
.login-aside{position:relative;box-sizing:border-box;width:65vw;height:100vh;padding:15px;overflow:hidden;background:color-mix(in srgb,rgb(var(--v-theme-primary)) 9%,rgb(var(--v-theme-surface)));color:rgb(var(--v-theme-on-surface))}.aside-brand{position:relative;z-index:5}.illustration-wrap{position:absolute;inset:0 0 10.5%;z-index:2;width:40%;margin:auto;animation:illustration-in .6s cubic-bezier(.25,.46,.45,.94) both}.illustration-wrap img{display:block;width:100%;height:100%;object-fit:contain}.aside-copy{position:absolute;right:0;bottom:80px;left:0;z-index:3;width:100%;text-align:center;animation:illustration-in .6s cubic-bezier(.25,.46,.45,.94) both}.aside-copy h1{margin:0;color:var(--admin-heading);font-size:24px;font-weight:400}.aside-copy p{margin:10px 0 0;color:var(--admin-muted);font-size:14px}.decor{position:absolute;z-index:1;opacity:0;animation:decor-in .8s cubic-bezier(.25,.46,.45,.94) forwards}.circle-outline{top:10%;left:25%;width:42px;height:42px;border:2px solid rgba(var(--v-theme-primary),.16);border-radius:50%}.square-rotated{top:50%;left:16%;width:60px;height:60px;background:rgba(var(--v-theme-primary),.07);transform:rotate(-25deg)}.circle-small{bottom:26%;left:30%;width:18px;height:18px;border-radius:50%;background:rgba(var(--v-theme-primary),.16);animation-delay:.3s}.bubble{top:-120px;right:-120px;width:360px;height:360px;border-radius:50%;background:rgba(var(--v-theme-primary),.05);animation-delay:.5s}.square-bottom{right:10%;bottom:10%;width:50px;height:50px;background:rgba(var(--v-theme-primary),.08);transform:rotate(45deg)}.dot{width:14px;height:14px;border-radius:50%;background:rgba(var(--v-theme-primary),.15)}.dot-one{top:140px;left:100px}.dot-two{top:46%;right:22%}@keyframes illustration-in{from{opacity:0;transform:translateX(-30px)}to{opacity:1;transform:none}}@keyframes decor-in{from{opacity:0;transform:translateY(24px)}to{opacity:1}}@media(max-width:1200px){.login-aside{width:60vw}.aside-copy{bottom:40px}}@media(max-width:1024px){.login-aside{display:none}}
.v-theme--moodownDark .login-aside{background:color-mix(in srgb,rgb(var(--v-theme-primary)) 7%,#070707)}.v-theme--moodownDark .illustration-wrap img{filter:brightness(1.55) saturate(.85)}
</style>
<style>
.v-theme--moodownDark .login-aside{background:color-mix(in srgb,rgb(var(--v-theme-primary)) 7%,#070707)}
.v-theme--moodownDark .login-aside .illustration-wrap img{filter:brightness(1.55) saturate(.85)}
.v-theme--moodownDark .login-aside .theme-orb{background:rgba(var(--v-theme-primary),.08);box-shadow:inset 0 0 22px rgba(0,0,0,.7);transform:rotate(-48deg)}
.v-theme--moodownDark .login-aside .theme-orb::after{inset:0 0 0 15px;background:#070707;opacity:1}
.v-theme--moodownDark .login-aside .squares-group .square{box-shadow:none}
</style>
<style scoped>
.theme-orb{top:3%;right:3%;width:50px;height:50px;border-radius:50%;background:rgba(var(--v-theme-primary),.1);animation-name:orb-in}.theme-orb::after{position:absolute;inset:12px;border-radius:50%;background:linear-gradient(135deg,#ffd666,#ffb020);content:"";opacity:.7}.squares-group{position:absolute;bottom:18px;left:20px;z-index:2;width:140px;height:140px;pointer-events:none}.squares-group .square{position:absolute;display:block;border-radius:8px;box-shadow:0 8px 24px rgba(64,87,167,.1);animation:square-in .7s cubic-bezier(.25,.46,.45,.94) both}.square-blue{top:12px;left:30px;z-index:2;width:50px;height:50px;background:rgba(var(--v-theme-primary),.3);transform:rotate(-10deg)}.square-soft{top:30px;left:48px;z-index:1;width:70px;height:70px;background:rgba(var(--v-theme-primary),.13);transform:rotate(10deg);animation-delay:.12s!important}.square-strong{top:66px;left:86px;z-index:3;width:32px;height:32px;background:rgba(var(--v-theme-primary),.42);animation-delay:.24s!important}@keyframes square-in{from{opacity:0;transform:translateX(-28px) rotate(-8deg)}to{opacity:1}}@keyframes orb-in{from{opacity:0;transform:translateY(-25px)}to{opacity:1;transform:none}}
</style>
