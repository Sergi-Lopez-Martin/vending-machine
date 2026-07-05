// SPA mode: the browser is the only API consumer, so a single public API base
// URL is enough and no server-side fetching ever happens.
export default defineNuxtConfig({
  ssr: false,
  compatibilityDate: '2026-07-04',
  devtools: { enabled: false },
  runtimeConfig: {
    public: {
      apiBase: 'http://localhost:8000/api',
    },
  },
})
