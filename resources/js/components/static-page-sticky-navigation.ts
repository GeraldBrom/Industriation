interface ScrollToElementOptions {
    behavior: ScrollBehavior;
    block: ScrollLogicalPosition;
  }
  
  document.addEventListener('DOMContentLoaded', (): void => {
    const navLinks: NodeListOf<HTMLAnchorElement> = document.querySelectorAll('.navigation-static__link[href^="#"]');
    
    const scrollToElement = (targetId: string): void => {
      const targetElement: HTMLElement | null = document.querySelector(targetId);
      
      if (targetElement) {
        const scrollOptions: ScrollToElementOptions = {
          behavior: 'smooth',
          block: 'start'
        };
        
        targetElement.scrollIntoView(scrollOptions);
        history.pushState(null, '', targetId);
      }
    };
    
    navLinks.forEach((link: HTMLAnchorElement): void => {
      link.addEventListener('click', (e: MouseEvent): void => {
        e.preventDefault();
        
        const targetId: string | null = link.getAttribute('href');
        
        if (targetId) {
          scrollToElement(targetId);
        }
      });
    });
  });
  