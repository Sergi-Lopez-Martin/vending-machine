// SPA mode: the browser is the only API consumer, so a single public API base
// URL is enough and no server-side fetching ever happens.
export default defineNuxtConfig({
  ssr: false,
  compatibilityDate: '2026-07-04',
  devtools: { enabled: false },
  css: ['~/assets/css/main.css'],
  app: {
    head: {
      title: 'RETRO VENDING',
      // Pixel fonts loaded from Google Fonts — no npm dependency. The browser
      // fetches them directly (the app runs client-side).
      link: [
        { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
        { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' },
        {
          rel: 'stylesheet',
          href: 'https://fonts.googleapis.com/css2?family=Press+Start+2P&family=VT323&display=swap',
        },
      ],
    },
  },
  runtimeConfig: {
    public: {
      apiBase: 'http://localhost:8000/api',
    },
  },
})
