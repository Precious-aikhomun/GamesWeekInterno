// js/header.js
(function () {
  var botonMenu = document.querySelector('.nav-toggle');
  var menu = document.getElementById('menu-principal');
  var botonSub = document.querySelector('.sub-toggle');
  var itemActividades = document.querySelector('.has-sub');
  var userMenu = document.getElementById('user-menu');
  var btnUserMenu = document.getElementById('btn-user-menu');

  function setMobileMenu(isOpen) {
    if (!menu || !botonMenu) return;
    menu.classList.toggle('is-open', isOpen);
    botonMenu.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    botonMenu.setAttribute('aria-label', isOpen ? 'Cerrar menú' : 'Abrir menú');
  }

  function setUserDropdown(isOpen) {
    if (!userMenu || !btnUserMenu) return;
    userMenu.classList.toggle('is-open', isOpen);
    btnUserMenu.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  }

  function setSubmenu(isOpen) {
    if (!itemActividades || !botonSub) return;
    itemActividades.classList.toggle('open', isOpen);
    if (isOpen) {
      itemActividades.classList.remove('is-dismissed');
    }
    botonSub.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  }

  if (botonMenu && menu) {
    botonMenu.addEventListener('click', function () {
      setMobileMenu(!menu.classList.contains('is-open'));
    });

    menu.addEventListener('click', function (e) {
      var target = e.target;
      if (target && target.tagName === 'A') {
        setMobileMenu(false);
      }
    });
  }

  if (botonSub && itemActividades) {
    botonSub.addEventListener('click', function () {
      setSubmenu(!itemActividades.classList.contains('open'));
    });

    itemActividades.addEventListener('mouseleave', function () {
      itemActividades.classList.remove('is-dismissed');
    });
  }

  if (btnUserMenu && userMenu) {
    btnUserMenu.addEventListener('click', function (e) {
      e.stopPropagation();
      setUserDropdown(!userMenu.classList.contains('is-open'));
    });

    userMenu.addEventListener('click', function (e) {
      var item = e.target.closest('.user-dropdown-item');
      if (item) {
        setUserDropdown(false);
        setMobileMenu(false);
      }
    });
  }

  document.addEventListener('click', function (e) {
    if (userMenu && userMenu.classList.contains('is-open') && !userMenu.contains(e.target)) {
      setUserDropdown(false);
    }
    if (itemActividades && itemActividades.classList.contains('open') && !itemActividades.contains(e.target)) {
      setSubmenu(false);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      if (userMenu && userMenu.classList.contains('is-open')) {
        setUserDropdown(false);
        if (btnUserMenu) btnUserMenu.focus();
      }
      if (itemActividades && (itemActividades.classList.contains('open') || itemActividades.matches(':hover'))) {
        var focusInsideSub = itemActividades.contains(document.activeElement);
        setSubmenu(false);
        itemActividades.classList.add('is-dismissed');
        if (focusInsideSub && botonSub) botonSub.focus();
      }
      if (menu && menu.classList.contains('is-open')) {
        setMobileMenu(false);
        if (botonMenu) botonMenu.focus();
      }
    }
  });

  window.addEventListener('resize', function () {
    if (window.innerWidth >= 900) {
      setMobileMenu(false);
    }
  });

  // Scrollspy ligero para resaltar la sección activa de portada en el header
  if ('IntersectionObserver' in window) {
    var sectionIds = ['eventos', 'programa', 'torneos', 'ponentes', 'como-llegar'];
    var sectionLinkMap = {
      eventos: document.querySelector('.site-header .menu > li > a[href*="#eventos"]'),
      programa: document.querySelector('.site-header .menu > li > a[href*="#programa"]'),
      torneos: document.querySelector('.site-header .menu > li > a[href*="#torneos"]'),
      ponentes: document.querySelector('.site-header .menu > li > a[href*="#ponentes"]'),
      'como-llegar': document.querySelector('.site-header .menu > li > a[href*="#como-llegar"]'),
    };
    var navTopLinks = Array.prototype.slice.call(
      document.querySelectorAll('.site-header .menu > li > a')
    );
    var observedSections = sectionIds
      .map(function (id) { return document.getElementById(id); })
      .filter(Boolean);

    if (observedSections.length > 0 && navTopLinks.length > 0) {
      var visibleSections = {};

      var setCurrentNavLink = function (activeLink) {
        navTopLinks.forEach(function (link) {
          var isMatch = link === activeLink;
          link.classList.toggle('is-current', isMatch);
          if (isMatch) {
            link.setAttribute('aria-current', 'location');
          } else {
            link.removeAttribute('aria-current');
          }
        });
      };

      var refreshScrollspy = function () {
        if (window.scrollY < 200) {
          setCurrentNavLink(null);
          return;
        }
        for (var i = 0; i < observedSections.length; i++) {
          var id = observedSections[i].id;
          if (visibleSections[id]) {
            setCurrentNavLink(sectionLinkMap[id] || null);
            return;
          }
        }
      };

      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          visibleSections[entry.target.id] = entry.isIntersecting;
        });
        refreshScrollspy();
      }, {
        rootMargin: '-20% 0px -65% 0px',
        threshold: 0,
      });

      observedSections.forEach(function (section) {
        observer.observe(section);
      });

      window.addEventListener('scroll', function () {
        if (window.scrollY < 200) {
          setCurrentNavLink(null);
        }
      }, { passive: true });
    }
  }

  // Ocultar solo el texto del título del header mientras el h1 grande de #inicio sea visible
  var siteHeader = document.querySelector('.site-header');
  var heroTitle = document.querySelector('#inicio h1');
  if (siteHeader && heroTitle) {
    var setHeroTitleVisible = function (isVisible) {
      siteHeader.classList.toggle('is-hero-title-visible', isVisible);
    };

    var checkHeroTitleVisibility = function () {
      var headerHeight = siteHeader.offsetHeight || 64;
      var rect = heroTitle.getBoundingClientRect();
      setHeroTitleVisible(rect.bottom > headerHeight && rect.top < window.innerHeight);
    };

    checkHeroTitleVisibility();

    if ('IntersectionObserver' in window) {
      var heroTitleObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          setHeroTitleVisible(entry.isIntersecting);
        });
      }, {
        rootMargin: '-' + (siteHeader.offsetHeight || 64) + 'px 0px 0px 0px',
        threshold: 0,
      });
      heroTitleObserver.observe(heroTitle);
    } else {
      window.addEventListener('scroll', checkHeroTitleVisibility, { passive: true });
    }
  }
})();
