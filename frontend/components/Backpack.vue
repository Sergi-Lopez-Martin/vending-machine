<script setup lang="ts">
// The customer's haul: the running list of products collected from the tray.
defineProps<{ items: string[] }>()
</script>

<template>
  <section class="backpack" aria-label="Backpack">
    <header class="head">
      <span class="title"><span class="pixel-emoji" aria-hidden="true">🎒</span> BACKPACK</span>
      <span class="count">{{ items.length }}</span>
    </header>
    <p v-if="items.length === 0" class="empty">Nothing bought yet</p>
    <ul v-else class="list">
      <li v-for="(name, index) in items" :key="index">{{ name }}</li>
    </ul>
  </section>
</template>

<style scoped>
.backpack {
  padding: 13px;
  background: var(--slot);
  border: 5px solid var(--slot-dark);
  box-shadow: inset 0 0 0 3px var(--slot-light);
}

.head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 10px;
}

.title {
  font-size: 12px;
  color: var(--cream);
}

.count {
  font-size: 14px;
  color: var(--blue);
}

.empty {
  font-family: var(--font-term);
  font-size: 16px;
  color: var(--muted);
}

.list {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-family: var(--font-term);
  font-size: 16px;
  color: var(--cream);
  list-style: none;
}

.list li::before {
  content: '• ';
  color: var(--amber);
}
</style>
