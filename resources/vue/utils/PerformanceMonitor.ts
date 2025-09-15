/**
 * Монитор производительности для фильтров каталога
 */
export class PerformanceMonitor {
  private metrics = new Map<string, number>()
  private timers = new Map<string, number>()
  private memoryBaseline: number = 0
  private isMonitoring = false

  /**
   * Начинает мониторинг производительности
   */
  startMonitoring(): void {
    if (this.isMonitoring) return

    this.isMonitoring = true
    this.memoryBaseline = this.getCurrentMemoryUsage()
    this.metrics.clear()
    this.timers.clear()

    console.log('🚀 Мониторинг производительности фильтров запущен')
  }

  /**
   * Останавливает мониторинг
   */
  stopMonitoring(): void {
    if (!this.isMonitoring) return

    this.isMonitoring = false
    console.log('⏹️ Мониторинг производительности остановлен')
  }

  /**
   * Начинает измерение времени операции
   */
  startTimer(operation: string): void {
    if (!this.isMonitoring) return

    this.timers.set(operation, performance.now())
  }

  /**
   * Завершает измерение времени операции
   */
  endTimer(operation: string): number {
    if (!this.isMonitoring || !this.timers.has(operation)) return 0

    const startTime = this.timers.get(operation)!
    const duration = performance.now() - startTime

    this.metrics.set(operation, duration)
    this.timers.delete(operation)

    if (duration > 100) {
      console.warn(`⚠️ Медленная операция: ${operation} (${duration.toFixed(2)}ms)`)
    }

    return duration
  }

  /**
   * Измеряет время выполнения функции
   */
  async measureAsync<T>(operation: string, fn: () => Promise<T>): Promise<T> {
    this.startTimer(operation)
    try {
      const result = await fn()
      this.endTimer(operation)
      return result
    } catch (error) {
      this.endTimer(operation)
      throw error
    }
  }

  /**
   * Измеряет время выполнения синхронной функции
   */
  measure<T>(operation: string, fn: () => T): T {
    this.startTimer(operation)
    try {
      const result = fn()
      this.endTimer(operation)
      return result
    } catch (error) {
      this.endTimer(operation)
      throw error
    }
  }

  /**
   * Записывает метрику производительности
   */
  recordMetric(name: string, value: number): void {
    if (!this.isMonitoring) return

    this.metrics.set(name, value)
  }

  /**
   * Увеличивает счетчик метрики
   */
  incrementCounter(name: string): void {
    if (!this.isMonitoring) return

    const current = this.metrics.get(name) || 0
    this.metrics.set(name, current + 1)
  }

  /**
   * Измеряет использование памяти
   */
  measureMemoryUsage(operation: string): void {
    if (!this.isMonitoring) return

    const currentMemory = this.getCurrentMemoryUsage()
    const memoryDiff = currentMemory - this.memoryBaseline

    this.recordMetric(`memory_${operation}`, memoryDiff)

    if (memoryDiff > 10) {
      console.warn(`🧠 Увеличение памяти в ${operation}: +${memoryDiff.toFixed(2)}MB`)
    }
  }

  /**
   * Анализирует производительность DOM операций
   */
  measureDomOperation<T>(operationName: string, fn: () => T): T {
    if (!this.isMonitoring) return fn()

    const beforeReflow = performance.now()
    const result = fn()
    const afterReflow = performance.now()

    const duration = afterReflow - beforeReflow
    this.recordMetric(`dom_${operationName}`, duration)

    if (duration > 16.67) { // Больше одного фрейма (60fps)
      console.warn(`🎨 Медленная DOM операция: ${operationName} (${duration.toFixed(2)}ms)`)
    }

    return result
  }

  /**
   * Получает отчет о производительности
   */
  getPerformanceReport(): PerformanceReport {
    const report: PerformanceReport = {
      timestamp: Date.now(),
      totalOperations: this.metrics.size,
      slowOperations: [],
      memoryUsage: this.getCurrentMemoryUsage() - this.memoryBaseline,
      metrics: Object.fromEntries(this.metrics),
      recommendations: []
    }

    // Анализируем медленные операции
    for (const [operation, duration] of this.metrics) {
      if (duration > 100) {
        report.slowOperations.push({
          operation,
          duration,
          impact: this.getImpactLevel(duration)
        })
      }
    }

    // Генерируем рекомендации
    report.recommendations = this.generateRecommendations(report)

    return report
  }

  /**
   * Выводит отчет в консоль
   */
  logPerformanceReport(): void {
    const report = this.getPerformanceReport()

    console.group('📊 Отчет о производительности фильтров')
    console.log(`⏱️ Всего операций: ${report.totalOperations}`)
    console.log(`🧠 Использование памяти: ${report.memoryUsage.toFixed(2)}MB`)

    if (report.slowOperations.length > 0) {
      console.group('⚠️ Медленные операции:')
      report.slowOperations.forEach(op => {
        console.log(`  ${op.operation}: ${op.duration.toFixed(2)}ms (${op.impact})`)
      })
      console.groupEnd()
    }

    if (report.recommendations.length > 0) {
      console.group('💡 Рекомендации:')
      report.recommendations.forEach(rec => {
        console.log(`  • ${rec}`)
      })
      console.groupEnd()
    }

    console.groupEnd()
  }

  /**
   * Создает профилировщик для детального анализа
   */
  createProfiler(name: string): FilterProfiler {
    return new FilterProfiler(name, this)
  }

  /**
   * Очищает все метрики
   */
  clearMetrics(): void {
    this.metrics.clear()
    this.timers.clear()
  }

  /**
   * Экспортирует метрики в JSON
   */
  exportMetrics(): string {
    return JSON.stringify({
      timestamp: Date.now(),
      metrics: Object.fromEntries(this.metrics),
      report: this.getPerformanceReport()
    }, null, 2)
  }

  private getCurrentMemoryUsage(): number {
    if ('memory' in performance) {
      return (performance as any).memory.usedJSHeapSize / 1024 / 1024
    }
    return 0
  }

  private getImpactLevel(duration: number): string {
    if (duration > 1000) return 'критический'
    if (duration > 500) return 'высокий'
    if (duration > 200) return 'средний'
    return 'низкий'
  }

  private generateRecommendations(report: PerformanceReport): string[] {
    const recommendations: string[] = []

    if (report.memoryUsage > 50) {
      recommendations.push('Рассмотрите оптимизацию использования памяти')
    }

    if (report.slowOperations.length > 5) {
      recommendations.push('Много медленных операций - используйте debouncing')
    }

    if (this.metrics.get('dom_updates') && this.metrics.get('dom_updates')! > 100) {
      recommendations.push('Батчуйте DOM обновления для лучшей производительности')
    }

    if (this.metrics.get('event_listeners') && this.metrics.get('event_listeners')! > 50) {
      recommendations.push('Используйте делегирование событий')
    }

    return recommendations
  }
}

/**
 * Профилировщик для детального анализа операций
 */
export class FilterProfiler {
  private steps: Array<{ name: string, timestamp: number, duration?: number }> = []
  private startTime: number

  constructor(
    private operationName: string,
    private monitor: PerformanceMonitor
  ) {
    this.startTime = performance.now()
    this.steps.push({ name: 'start', timestamp: this.startTime })
  }

  /**
   * Добавляет шаг профилирования
   */
  step(stepName: string): void {
    const now = performance.now()
    const lastStep = this.steps[this.steps.length - 1]

    if (lastStep) {
      lastStep.duration = now - lastStep.timestamp
    }

    this.steps.push({ name: stepName, timestamp: now })
  }

  /**
   * Завершает профилирование
   */
  finish(): ProfileResult {
    const endTime = performance.now()
    const lastStep = this.steps[this.steps.length - 1]

    if (lastStep) {
      lastStep.duration = endTime - lastStep.timestamp
    }

    const result: ProfileResult = {
      operationName: this.operationName,
      totalDuration: endTime - this.startTime,
      steps: this.steps,
      bottlenecks: this.findBottlenecks()
    }

    this.monitor.recordMetric(`profile_${this.operationName}`, result.totalDuration)
    return result
  }

  private findBottlenecks(): Array<{ step: string, duration: number }> {
    return this.steps
      .filter(step => step.duration && step.duration > 10)
      .map(step => ({ step: step.name, duration: step.duration! }))
      .sort((a, b) => b.duration - a.duration)
  }
}

// Типы для отчетов
export interface PerformanceReport {
  timestamp: number
  totalOperations: number
  slowOperations: Array<{
    operation: string
    duration: number
    impact: string
  }>
  memoryUsage: number
  metrics: Record<string, number>
  recommendations: string[]
}

export interface ProfileResult {
  operationName: string
  totalDuration: number
  steps: Array<{ name: string, timestamp: number, duration?: number }>
  bottlenecks: Array<{ step: string, duration: number }>
}

// Глобальный экземпляр монитора
export const performanceMonitor = new PerformanceMonitor()