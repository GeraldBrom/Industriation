/// <reference types="vite/client" />

declare module '*.vue' {
  import type { DefineComponent } from 'vue'
  const component: DefineComponent<{}, {}, any>
  export default component
}

interface ImportMetaEnv {
  readonly VITE_APP_NAME: string
  readonly VITE_APP_ENV: string
  readonly VITE_APP_DEBUG: string
  readonly VITE_APP_URL: string
  readonly VITE_APP_TIMEZONE: string
  readonly VITE_API_BASE_URL: string
}

interface ImportMeta {
  readonly env: ImportMetaEnv
}

// Глобальные типы для window
declare global {
  interface Window {
    axios: any
    VueApp: any
    openAuthModal?: () => void;
    catalogFloatingPanel?: {
      show: () => void;
      hide: () => void;
      toggle: () => void;
    };
    stickyModal?: any; // Для обратной совместимости
    vueComponentsInitialized?: boolean;
    catalogFloatingPanelObserver?: MutationObserver;
    callUsModalClickHandler?: (event: Event) => void;
    authModalClickHandler?: (event: Event) => void;
    appConfig?: {
      imagesBaseUrl: string;
      csrfToken: string;
      locale: string;
    };
  }
}

export {}
