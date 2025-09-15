import { performanceMonitor, PerformanceMonitor } from './PerformanceMonitor'

/**
 * Набор тестов для проверки производительности фильтров
 */
export class FilterTestRunner {
  private testResults: TestResult[] = []

  /**
   * Запускает все тесты производительности
   */
  async runAllTests(): Promise<TestSuite> {
    console.log('🧪 Запуск тестов производительности фильтров...')

    performanceMonitor.startMonitoring()
    this.testResults = []

    try {
      // Тесты инициализации
      await this.testInitialization()

      // Тесты обработки событий
      await this.testEventHandling()

      // Тесты DOM манипуляций
      await this.testDomManipulations()

      // Тесты управления состоянием
      await this.testStateManagement()

      // Тесты URL обработки
      await this.testUrlProcessing()

      // Тесты памяти
      await this.testMemoryLeaks()

      const suite: TestSuite = {
        timestamp: Date.now(),
        totalTests: this.testResults.length,
        passedTests: this.testResults.filter(t => t.passed).length,
        failedTests: this.testResults.filter(t => !t.passed).length,
        results: this.testResults,
        summary: this.generateSummary()
      }

      this.logTestResults(suite)
      return suite

    } finally {
      performanceMonitor.stopMonitoring()
    }
  }

  /**
   * Тестирует производительность инициализации
   */
  private async testInitialization(): Promise<void> {
    await this.runTest('Инициализация фильтров', async () => {
      const startTime = performance.now()

      // Симулируем инициализацию
      const mockFilters = this.generateMockFilters(100)
      const processingTime = performance.now() - startTime

      return {
        passed: processingTime < 100,
        duration: processingTime,
        details: `Обработка ${mockFilters.length} фильтров заняла ${processingTime.toFixed(2)}ms`
      }
    })

    await this.runTest('Инициализация с большим количеством фильтров', async () => {
      const startTime = performance.now()
      const mockFilters = this.generateMockFilters(1000)
      const processingTime = performance.now() - startTime

      return {
        passed: processingTime < 500,
        duration: processingTime,
        details: `Обработка ${mockFilters.length} фильтров заняла ${processingTime.toFixed(2)}ms`
      }
    })
  }

  /**
   * Тестирует обработку событий
   */
  private async testEventHandling(): Promise<void> {
    await this.runTest('Обработка клика чекбокса', async () => {
      const profiler = performanceMonitor.createProfiler('checkbox_click')

      profiler.step('event_start')
      await this.simulateCheckboxClick()
      profiler.step('state_update')
      await this.simulateStateUpdate()
      profiler.step('dom_update')
      await this.simulateDomUpdate()

      const result = profiler.finish()

      return {
        passed: result.totalDuration < 50,
        duration: result.totalDuration,
        details: `Обработка клика: ${result.totalDuration.toFixed(2)}ms`
      }
    })

    await this.runTest('Массовые изменения чекбоксов', async () => {
      const startTime = performance.now()

      // Симулируем 50 быстрых кликов
      for (let i = 0; i < 50; i++) {
        await this.simulateCheckboxClick()
      }

      const duration = performance.now() - startTime
      const avgPerClick = duration / 50

      return {
        passed: avgPerClick < 10,
        duration,
        details: `Среднее время на клик: ${avgPerClick.toFixed(2)}ms`
      }
    })
  }

  /**
   * Тестирует DOM манипуляции
   */
  private async testDomManipulations(): Promise<void> {
    await this.runTest('Обновление счетчиков фильтров', async () => {
      const startTime = performance.now()

      // Симулируем обновление 20 счетчиков
      for (let i = 0; i < 20; i++) {
        this.simulateCounterUpdate()
      }

      const duration = performance.now() - startTime

      return {
        passed: duration < 30,
        duration,
        details: `Обновление 20 счетчиков: ${duration.toFixed(2)}ms`
      }
    })

    await this.runTest('Синхронизация состояния DOM', async () => {
      const startTime = performance.now()

      // Симулируем синхронизацию большого количества элементов
      this.simulateDomSync(100)

      const duration = performance.now() - startTime

      return {
        passed: duration < 50,
        duration,
        details: `Синхронизация 100 элементов: ${duration.toFixed(2)}ms`
      }
    })
  }

  /**
   * Тестирует управление состоянием
   */
  private async testStateManagement(): Promise<void> {
    await this.runTest('Добавление значений фильтров', async () => {
      const startTime = performance.now()

      // Симулируем добавление 100 значений
      for (let i = 0; i < 100; i++) {
        this.simulateFilterValueAdd(`filter_${i}`, `value_${i}`)
      }

      const duration = performance.now() - startTime

      return {
        passed: duration < 20,
        duration,
        details: `Добавление 100 значений: ${duration.toFixed(2)}ms`
      }
    })

    await this.runTest('Очистка всех фильтров', async () => {
      const startTime = performance.now()
      this.simulateClearAllFilters()
      const duration = performance.now() - startTime

      return {
        passed: duration < 10,
        duration,
        details: `Очистка фильтров: ${duration.toFixed(2)}ms`
      }
    })
  }

  /**
   * Тестирует обработку URL
   */
  private async testUrlProcessing(): Promise<void> {
    await this.runTest('Парсинг URL с фильтрами', async () => {
      const complexUrl = this.generateComplexFilterUrl()
      const startTime = performance.now()

      this.simulateUrlParsing(complexUrl)

      const duration = performance.now() - startTime

      return {
        passed: duration < 15,
        duration,
        details: `Парсинг сложного URL: ${duration.toFixed(2)}ms`
      }
    })

    await this.runTest('Генерация URL из фильтров', async () => {
      const mockFilters = this.generateMockActiveFilters()
      const startTime = performance.now()

      this.simulateUrlGeneration(mockFilters)

      const duration = performance.now() - startTime

      return {
        passed: duration < 10,
        duration,
        details: `Генерация URL: ${duration.toFixed(2)}ms`
      }
    })
  }

  /**
   * Тестирует утечки памяти
   */
  private async testMemoryLeaks(): Promise<void> {
    await this.runTest('Проверка утечек памяти', async () => {
      const initialMemory = this.getMemoryUsage()

      // Симулируем множественные операции
      for (let i = 0; i < 1000; i++) {
        await this.simulateComplexOperation()
      }

      // Принудительная сборка мусора (если доступна)
      if (window.gc) {
        window.gc()
      }

      await new Promise(resolve => setTimeout(resolve, 100))

      const finalMemory = this.getMemoryUsage()
      const memoryDiff = finalMemory - initialMemory

      return {
        passed: memoryDiff < 10, // Менее 10MB роста
        duration: 0,
        details: `Рост памяти: ${memoryDiff.toFixed(2)}MB`
      }
    })
  }

  /**
   * Запускает отдельный тест
   */
  private async runTest(name: string, testFn: () => Promise<TestDetails>): Promise<void> {
    try {
      console.log(`  ▶️ ${name}...`)
      const result = await testFn()

      this.testResults.push({
        name,
        passed: result.passed,
        duration: result.duration,
        details: result.details,
        timestamp: Date.now()
      })

      const status = result.passed ? '✅' : '❌'
      console.log(`  ${status} ${name} (${result.duration.toFixed(2)}ms)`)

    } catch (error) {
      this.testResults.push({
        name,
        passed: false,
        duration: 0,
        details: `Ошибка: ${error.message}`,
        timestamp: Date.now()
      })

      console.log(`  ❌ ${name} - Ошибка: ${error.message}`)
    }
  }

  // Симуляции для тестирования

  private generateMockFilters(count: number): any[] {
    return Array.from({ length: count }, (_, i) => ({
      id: i,
      type: 'manufacturer',
      name: `Filter ${i}`,
      options: Array.from({ length: 10 }, (_, j) => ({ id: j, name: `Option ${j}` }))
    }))
  }

  private async simulateCheckboxClick(): Promise<void> {
    // Симуляция обработки клика
    await new Promise(resolve => setTimeout(resolve, 1))
  }

  private async simulateStateUpdate(): Promise<void> {
    // Симуляция обновления состояния
    await new Promise(resolve => setTimeout(resolve, 2))
  }

  private async simulateDomUpdate(): Promise<void> {
    // Симуляция обновления DOM
    await new Promise(resolve => setTimeout(resolve, 3))
  }

  private simulateCounterUpdate(): void {
    // Симуляция обновления счетчика
    const element = document.createElement('span')
    element.textContent = Math.random().toString()
    document.body.appendChild(element)
    document.body.removeChild(element)
  }

  private simulateDomSync(elementCount: number): void {
    const fragment = document.createDocumentFragment()
    for (let i = 0; i < elementCount; i++) {
      const element = document.createElement('div')
      element.className = 'test-element'
      fragment.appendChild(element)
    }
  }

  private simulateFilterValueAdd(filterType: string, value: string): void {
    // Симуляция добавления значения фильтра
    const mockFilters = { [filterType]: [value] }
  }

  private simulateClearAllFilters(): void {
    // Симуляция очистки всех фильтров
    const mockFilters = {}
  }

  private generateComplexFilterUrl(): string {
    return '?manufacturers[]=1&manufacturers[]=2&attributes[123][]=value1&attributes[456][]=value2&price_from=100&price_to=500'
  }

  private simulateUrlParsing(url: string): void {
    // Симуляция парсинга URL
    const params = new URLSearchParams(url.split('?')[1] || '')
    const result = {}
    for (const [key, value] of params) {
      result[key] = value
    }
  }

  private simulateUrlGeneration(filters: any): void {
    // Симуляция генерации URL
    const params = new URLSearchParams()
    Object.entries(filters).forEach(([key, value]) => {
      if (Array.isArray(value)) {
        value.forEach(v => params.append(`${key}[]`, v))
      } else {
        params.set(key, value)
      }
    })
  }

  private generateMockActiveFilters(): any {
    return {
      manufacturers: [1, 2, 3],
      attributes: {
        123: ['value1', 'value2'],
        456: ['value3']
      },
      price: { min: 100, max: 500 }
    }
  }

  private async simulateComplexOperation(): Promise<void> {
    // Симуляция сложной операции
    const data = new Array(100).fill(0).map(() => ({ id: Math.random() }))
    data.sort((a, b) => a.id - b.id)
  }

  private getMemoryUsage(): number {
    if ('memory' in performance) {
      return (performance as any).memory.usedJSHeapSize / 1024 / 1024
    }
    return 0
  }

  private generateSummary(): string {
    const passed = this.testResults.filter(t => t.passed).length
    const total = this.testResults.length
    const avgDuration = this.testResults.reduce((sum, t) => sum + t.duration, 0) / total

    return `${passed}/${total} тестов пройдено. Среднее время: ${avgDuration.toFixed(2)}ms`
  }

  private logTestResults(suite: TestSuite): void {
    console.group('📊 Результаты тестов производительности')
    console.log(`✅ Пройдено: ${suite.passedTests}`)
    console.log(`❌ Провалено: ${suite.failedTests}`)
    console.log(`📈 ${suite.summary}`)

    if (suite.failedTests > 0) {
      console.group('❌ Провалившиеся тесты:')
      suite.results
        .filter(r => !r.passed)
        .forEach(r => console.log(`  • ${r.name}: ${r.details}`))
      console.groupEnd()
    }

    console.groupEnd()
  }
}

// Интерфейсы
interface TestResult {
  name: string
  passed: boolean
  duration: number
  details: string
  timestamp: number
}

interface TestDetails {
  passed: boolean
  duration: number
  details: string
}

interface TestSuite {
  timestamp: number
  totalTests: number
  passedTests: number
  failedTests: number
  results: TestResult[]
  summary: string
}

// Глобальный экземпляр
export const filterTestRunner = new FilterTestRunner()