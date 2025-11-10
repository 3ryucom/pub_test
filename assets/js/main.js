const navToggle = document.querySelector('.mobile-toggle');
const mobileNav = document.querySelector('.mobile-nav');

if (navToggle && mobileNav) {
  const toggleMenu = () => {
    const isOpen = mobileNav.classList.toggle('active');
    navToggle.classList.toggle('active', isOpen);
    navToggle.setAttribute('aria-expanded', String(isOpen));
    navToggle.setAttribute('aria-label', isOpen ? 'メニューを閉じる' : 'メニューを開く');
    navToggle.textContent = isOpen ? '✕' : '☰';
    mobileNav.setAttribute('aria-hidden', String(!isOpen));
  };

  const closeMenu = () => {
    mobileNav.classList.remove('active');
    navToggle.classList.remove('active');
    navToggle.setAttribute('aria-expanded', 'false');
    navToggle.setAttribute('aria-label', 'メニューを開く');
    navToggle.textContent = '☰';
    mobileNav.setAttribute('aria-hidden', 'true');
  };

  navToggle.addEventListener('click', event => {
    event.stopPropagation();
    toggleMenu();
  });

  mobileNav.addEventListener('click', event => {
    if (event.target.tagName === 'A') {
      closeMenu();
    }
  });

  document.addEventListener('click', event => {
    if (!mobileNav.contains(event.target) && event.target !== navToggle) {
      if (mobileNav.classList.contains('active')) {
        closeMenu();
      }
    }
  });

  window.addEventListener('resize', () => {
    if (window.innerWidth > 768 && mobileNav.classList.contains('active')) {
      closeMenu();
    }
  });
}

document.querySelectorAll('a[href^="#"]').forEach(anchor => {
  anchor.addEventListener('click', event => {
    const targetId = anchor.getAttribute('href');
    if (targetId.length > 1) {
      event.preventDefault();
      const target = document.querySelector(targetId);
      if (target) {
        window.scrollTo({
          top: target.offsetTop - 80,
          behavior: 'smooth'
        });
      }
    }
  });
});
