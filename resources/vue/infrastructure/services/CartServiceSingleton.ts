import { CartApplicationService } from '../../application/services/CartApplicationService.ts'
import { ManageCartUseCase } from '../../application/useCase/ManageCartUseCase.ts'
import { HybridCartRepository } from '../repositories/HybridCartRepository.ts'

/**
 * Синглтон для сервисов корзины
 * Обеспечивает единый экземпляр сервисов во всем приложении
 */
class CartServiceSingleton {
  private static instance: CartServiceSingleton
  private _cartRepository: HybridCartRepository
  private _cartApplicationService: CartApplicationService
  private _manageCartUseCase: ManageCartUseCase

  private constructor() {
    this._cartRepository = new HybridCartRepository()
    this._cartApplicationService = new CartApplicationService(this._cartRepository)
    this._manageCartUseCase = new ManageCartUseCase(this._cartApplicationService)
  }

  public static getInstance(): CartServiceSingleton {
    if (!CartServiceSingleton.instance) {
      CartServiceSingleton.instance = new CartServiceSingleton()
    }
    return CartServiceSingleton.instance
  }

  public get cartRepository(): HybridCartRepository {
    return this._cartRepository
  }

  public get cartApplicationService(): CartApplicationService {
    return this._cartApplicationService
  }

  public get manageCartUseCase(): ManageCartUseCase {
    return this._manageCartUseCase
  }
}

export const cartServiceSingleton = CartServiceSingleton.getInstance()
