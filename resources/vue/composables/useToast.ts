import { ref, createApp, h } from 'vue'
import Toast from '../presentation/components/ui/Toast.vue'

interface ToastOptions {
  type?: 'success' | 'error' | 'warning' | 'info'
  title?: string
  message: string
  duration?: number
  closable?: boolean
}

interface ToastInstance {
  id: string
  app: any
  container: HTMLDivElement
}

const toasts = ref<ToastInstance[]>([])

let toastId = 0

export function useToast() {
  const show = (options: ToastOptions) => {
    const id = `toast-${++toastId}`
    
    // Создаем контейнер для toast
    const container = document.createElement('div')
    container.id = id
    document.body.appendChild(container)
    
    // Создаем Vue приложение с Toast компонентом
    const app = createApp({
      render() {
        return h(Toast, {
          ...options,
          onClose: () => {
            remove(id)
          }
        })
      }
    })
    
    // Монтируем приложение
    app.mount(container)
    
    // Сохраняем ссылку на toast
    toasts.value.push({
      id,
      app,
      container
    })
    
    return id
  }
  
  const remove = (id: string) => {
    const index = toasts.value.findIndex(toast => toast.id === id)
    if (index > -1) {
      const toast = toasts.value[index]
      
      // Размонтируем приложение
      toast.app.unmount()
      
      // Удаляем контейнер из DOM
      if (toast.container.parentNode) {
        toast.container.parentNode.removeChild(toast.container)
      }
      
      // Удаляем из массива
      toasts.value.splice(index, 1)
    }
  }
  
  const success = (message: string, title?: string, options?: Partial<ToastOptions>) => {
    return show({
      type: 'success',
      message,
      title,
      ...options
    })
  }
  
  const error = (message: string, title?: string, options?: Partial<ToastOptions>) => {
    return show({
      type: 'error',
      message,
      title,
      duration: 7000, // Ошибки показываем дольше
      ...options
    })
  }
  
  const warning = (message: string, title?: string, options?: Partial<ToastOptions>) => {
    return show({
      type: 'warning',
      message,
      title,
      ...options
    })
  }
  
  const info = (message: string, title?: string, options?: Partial<ToastOptions>) => {
    return show({
      type: 'info',
      message,
      title,
      ...options
    })
  }
  
  const clear = () => {
    toasts.value.forEach(toast => {
      remove(toast.id)
    })
  }
  
  return {
    show,
    success,
    error,
    warning,
    info,
    remove,
    clear
  }
}
