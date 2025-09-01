import './bootstrap';

// Импорт TypeScript/Vue приложения
import '../vue/main';

// Импорт header функциональности
import './components/header-sticky.ts';
import './components/header-auth-updater.ts';

// Импорт галереи товара
import './components/product-gallery.ts';

// Импорт компонента количества товара
import './components/product-quantity.ts';

// Импорт флагов стран
import { initCountryFlags } from './components/country-flags.ts';

// Импорт каталога пагинации
import './components/catalog-pagination.ts';

// Импорт синхронизации высоты карточек товаров
import './components/product-card-height-sync.ts';

// Импорт галереи изображений карточек товаров
import './components/product-card-gallery.ts';

// Инициализация флагов стран
initCountryFlags();
