/**
 * Header component functionality
 * Handles sticky header behavior and dropdown menus
 */

interface HeaderElements {
    stickyHeader: HTMLElement | null;
    stickyPlaceholder: HTMLElement | null;
    menuItems: NodeListOf<Element>;
    mobileNav: Element | null;
}

class HeaderController {
    private elements: HeaderElements;
    private isScrolled: boolean = false;
    private stickyHeaderHeight: number = 0;

    constructor() {
        this.elements = {
            stickyHeader: document.getElementById('sticky-header'),
            stickyPlaceholder: document.getElementById('sticky-placeholder'),
            menuItems: document.querySelectorAll('.header__nav-menu-item.nav-dropdown[data-dropdown]'),
            mobileNav: document.querySelector('.mobile-navigation')
        };

        this.init();
    }

    private init(): void {
        // Простая инициализация после загрузки DOM
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.setupEventListeners());
        } else {
            this.setupEventListeners();
        }
    }

    private setupEventListeners(): void {
        this.initStickyHeader();
        this.initDropdownMenus();
        this.initMobileNavigation();
    }

    /**
     * Initialize sticky header behavior
     */
    private initStickyHeader(): void {
        if (!this.elements.stickyHeader || !this.elements.stickyPlaceholder) return;

        // Calculate initial offset
        this.calculateInitialOffset();

        // Initial check
        this.updateStickyHeader();

        // Listen for scroll events with throttling
        let ticking = false;
        const onScroll = () => {
            if (!ticking) {
                requestAnimationFrame(() => {
                    this.updateStickyHeader();
                    ticking = false;
                });
                ticking = true;
            }
        };

        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', () => {
            this.calculateInitialOffset();
            this.updateStickyHeader();
        }, { passive: true });
    }

    private calculateInitialOffset(): void {
        // Теперь sticky активируется сразу при скролле
        // так как у нас нет верхней панели
    }

    private updateStickyHeader(): void {
        if (!this.elements.stickyHeader || !this.elements.stickyPlaceholder) return;

        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        // Активируем sticky при любом скролле
        const shouldBeSticky = scrollTop > 54; // 72 - высота header__top-panel

        if (shouldBeSticky !== this.isScrolled) {
            this.isScrolled = shouldBeSticky;
            
            if (this.isScrolled) {
                // Measure header height before making it fixed
                this.stickyHeaderHeight = this.elements.stickyHeader.offsetHeight;

                // Add fixed class and set placeholder height
                this.elements.stickyHeader.classList.add('header__main-panel--fixed');
                this.elements.stickyPlaceholder.classList.add('header__sticky-placeholder--active');
                this.elements.stickyPlaceholder.style.height = this.stickyHeaderHeight + 'px';

                // Добавляем класс к body для стилизации при sticky режиме
                document.body.classList.add('has-sticky-panel');

                // Дополнительные действия при активации sticky режима
                // (например, изменение стилей основного header)
            } else {
                // Remove fixed class and reset placeholder
                this.elements.stickyHeader.classList.remove('header__main-panel--fixed');
                this.elements.stickyPlaceholder.classList.remove('header__sticky-placeholder--active');
                this.elements.stickyPlaceholder.style.height = '0px';

                // Убираем класс с body при выходе из sticky режима
                document.body.classList.remove('has-sticky-panel');

                // Сброс дополнительных стилей
                // при выходе из sticky режима
            }
        }
    }

    /**
     * Initialize dropdown menus
     */
    private initDropdownMenus(): void {
        this.elements.menuItems.forEach(item => {
            const dropdownId = item.getAttribute('data-dropdown');
            const dropdown = document.getElementById(`dropdown-${dropdownId}`);
            
            if (!dropdown) return;

            let hideTimeout: number;

            // Show dropdown on mouse enter
            item.addEventListener('mouseenter', () => {
                clearTimeout(hideTimeout);
                this.hideDropdowns(); // Hide other dropdowns
                dropdown.style.display = 'block';
            });

            // Hide dropdown on mouse leave
            item.addEventListener('mouseleave', () => {
                hideTimeout = window.setTimeout(() => {
                    dropdown.style.display = 'none';
                }, 100);
            });

            // Keep dropdown open when hovering over it
            dropdown.addEventListener('mouseenter', () => {
                clearTimeout(hideTimeout);
            });

            dropdown.addEventListener('mouseleave', () => {
                dropdown.style.display = 'none';
            });
        });

        // Hide dropdowns when clicking outside
        document.addEventListener('click', (e) => {
            if (!(e.target as Element).closest('.header__nav-menu-item')) {
                this.hideDropdowns();
            }
        });
    }

    private hideDropdowns(): void {
        const allDropdowns = document.querySelectorAll('.header__dropdown, .nav-dropdown__menu');
        allDropdowns.forEach(dropdown => {
            (dropdown as HTMLElement).style.display = 'none';
        });
    }

    /**
     * Initialize mobile navigation
     */
    private initMobileNavigation(): void {
        if (!this.elements.mobileNav) return;

        // Show/hide mobile navigation based on screen size
        const toggleMobileNav = () => {
            if (window.innerWidth < 1000) {
                (this.elements.mobileNav as HTMLElement).style.display = 'block';
            } else {
                (this.elements.mobileNav as HTMLElement).style.display = 'none';
            }
        };

        // Initial check
        toggleMobileNav();

        // Listen for resize events
        window.addEventListener('resize', toggleMobileNav);

        // Обработка кнопок каталога теперь выполняется Vue компонентом SidebarCatalog
        // поэтому удаляем пустой обработчик из header-sticky.ts
    }

    /**
     * Update cart count display (обновлено под БЭМ классы)
     */
    public updateCartCount(count: number): void {
        const cartCountElements = document.querySelectorAll('.header__action-counter, .mobile-cart-count');
        cartCountElements.forEach(element => {
            const el = element as HTMLElement;
            if (el.closest('.header__action--cart')) {
                el.textContent = count.toString();
                el.style.display = count > 0 ? 'block' : 'none';
            }
        });
    }

    /**
     * Update wishlist count display (обновлено под БЭМ классы)
     */
    public updateWishlistCount(count: number): void {
        const wishlistCountElements = document.querySelectorAll('.header__action-counter, .wishlist-data-mobile');
        wishlistCountElements.forEach(element => {
            const el = element as HTMLElement;
            if (el.closest('.header__action--wishlist')) {
                el.textContent = count.toString();
                el.style.display = count > 0 ? 'block' : 'none';
            }
        });
    }

    /**
     * Update compare count display (обновлено под БЭМ классы)
     */
    public updateCompareCount(count: number): void {
        const compareCountElements = document.querySelectorAll('.header__action-counter, .compare-data-mobile');
        compareCountElements.forEach(element => {
            const el = element as HTMLElement;
            if (el.closest('.header__action--compare')) {
                el.textContent = count.toString();
                el.style.display = count > 0 ? 'block' : 'none';
            }
        });
    }
}

// Initialize header controller when DOM is ready
let headerController: HeaderController;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        headerController = new HeaderController();
    });
} else {
    headerController = new HeaderController();
}

// Export functions for global use
export const headerControls = {
    updateCartCount: (count: number) => headerController?.updateCartCount(count),
    updateWishlistCount: (count: number) => headerController?.updateWishlistCount(count),
    updateCompareCount: (count: number) => headerController?.updateCompareCount(count)
};

// Make it available globally for backward compatibility
(window as any).headerControls = headerControls;
