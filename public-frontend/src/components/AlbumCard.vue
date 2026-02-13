<script setup lang="ts">
type Props = {
  title: string
  dateText?: string | null
  countText?: string | null
  coverUrl?: string | null
}

defineProps<Props>()
</script>

<template>
  <button class="card" type="button">
    <div class="imgWrap">
      <img v-if="coverUrl" class="img" :src="coverUrl" :alt="title" loading="lazy" />
      <div v-else class="imgFallback" />

      <div class="overlay" />

      <div class="meta">
        <div class="title">{{ title }}</div>
        <div class="sub">
          <span v-if="dateText">{{ dateText }}</span>
          <span v-if="countText">{{ countText }}</span>
        </div>
      </div>

      <div class="corner">
        <span class="cornerIcon">↘</span>
      </div>
    </div>
  </button>
</template>

<style scoped>
.card{
  border: none;
  background: transparent;
  padding: 0;
  cursor: pointer;
  text-align: left;
}

.imgWrap{
  position: relative;
  border-radius: 0;
  overflow: hidden;
  height: 180px;
  background: #e9eef6;
}

.img{
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.imgFallback{
  width: 100%;
  height: 100%;
  background: linear-gradient(135deg, #0b2f55 0%, #3d6ea5 100%);
}

.overlay{
  position:absolute;
  inset:0;
  background: linear-gradient(180deg, rgba(0,0,0,0) 35%, rgba(3,34,71,.86) 100%);
}

.meta{
  position:absolute;
  left: 12px;
  right: 40px;
  bottom: 12px;
  color: #fff;
}

.title{
  font-weight: 800;
  font-size: 13px;
  line-height: 1.25;
  text-transform: uppercase;

  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.sub{
  margin-top: 6px;
  font-size: 12px;
  opacity: .95;
  display:flex;
  flex-direction: column;
  gap: 2px;
}

.corner{
  position:absolute;
  right: 10px;
  bottom: 10px;
  width: 26px;
  height: 26px;
  display:flex;
  align-items:center;
  justify-content:center;
  border-radius: 2px;
  background: rgba(255,255,255,.12);
  border: 1px solid rgba(255,255,255,.18);
}
.cornerIcon{
  color:#fff;
  font-weight: 800;
  font-size: 14px;
  line-height: 1;
}
</style>
