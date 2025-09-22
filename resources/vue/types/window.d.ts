import { AxiosInstance } from 'axios'

declare global {
  interface Window {
    axios: AxiosInstance
    ajaxCache: {
      clear: () => void
      clearExpired: () => void
      getStats: () => { size: number; entries: string[] }
      debug: () => void
    }
    ajaxCacheInstance: any
  }
}

export {}