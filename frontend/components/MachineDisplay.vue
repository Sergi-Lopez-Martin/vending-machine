<script setup lang="ts">
// The machine's green-phosphor display: shows current credit and the latest
// message. Purely presentational — the message text is decided by the composable.
defineProps<{
  message: string
  creditInCents: number
}>()
</script>

<template>
  <div class="display">
    <div class="row">
      <span class="label">CREDIT</span>
      <span class="value">{{ formatCredit(creditInCents) }}</span>
    </div>
    <div class="divider" aria-hidden="true" />
    <p class="message" aria-live="polite">{{ message }}</p>
  </div>
</template>

<style scoped>
.display {
  position: relative;
  overflow: hidden;
  padding: 14px 16px;
  color: var(--phosphor);
  background: var(--display-bg);
  border: 4px solid #0e2a16;
  box-shadow:
    inset 0 0 0 2px #133a1f,
    inset 0 0 26px rgba(95, 224, 122, 0.22),
    0 0 0 4px var(--cabinet-dark);
  text-shadow: 0 0 6px rgba(95, 224, 122, 0.7);
}

/* Scanlines over the glass. */
.display::after {
  content: '';
  position: absolute;
  inset: 0;
  pointer-events: none;
  background: repeating-linear-gradient(transparent 0 2px, rgba(0, 0, 0, 0.28) 2px 4px);
}

.row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
}

.label {
  font-size: 10px;
}

.value {
  font-size: 18px;
}

.divider {
  margin: 10px 0;
  border-top: 3px dotted var(--phosphor-dim);
  opacity: 0.85;
}

.message {
  min-height: 1.2em;
  font-size: 10px;
  line-height: 1.5;
}

@media (max-width: 480px) {
  .value {
    font-size: 16px;
  }
}
</style>
