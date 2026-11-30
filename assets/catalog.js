/* ES5 for the market iPad. Browsing, prices and category links also work without scripts. */
(function () {
  'use strict';

  function ancestor(element, attribute) {
    while (element && element.nodeType === 1) {
      if (element.hasAttribute(attribute)) return element;
      element = element.parentNode;
    }
    return null;
  }

  function showImage(image, src, srcset) {
    image.removeAttribute('data-src');
    image.removeAttribute('data-srcset');
    if (srcset) {
      image.setAttribute('srcset', srcset);
    } else {
      image.removeAttribute('srcset');
    }
    if (src) {
      image.src = src;
    } else {
      image.removeAttribute('src');
    }
    image.hidden = !src;
  }

  function loadFrame(frame) {
    // A variant choice may already have loaded its own image before this callback.
    var pending = frame.querySelector('[data-src]');
    if (pending) showImage(pending, pending.getAttribute('data-src'), pending.getAttribute('data-srcset'));
  }

  var observer;
  if (typeof window.IntersectionObserver === 'function') {
    observer = new window.IntersectionObserver(function (entries) {
      for (var i = 0; i < entries.length; i++) {
        if (entries[i].isIntersecting || entries[i].intersectionRatio > 0) {
          observer.unobserve(entries[i].target);
          loadFrame(entries[i].target);
        }
      }
    }, { rootMargin: '350px 0px' });
  }
  var deferred = document.querySelectorAll('[data-catalog-image][data-src]');
  for (var i = 0; i < deferred.length; i++) {
    var frame = deferred[i].parentNode;
    if (observer) observer.observe(frame);
    else loadFrame(frame);
  }

  function updateVariant(select) {
    var card = ancestor(select, 'data-catalog-card');
    var data = JSON.parse(select.options[select.selectedIndex].getAttribute('data-display'));
    var image = card.querySelector('[data-catalog-image]');
    image.alt = data.alt;
    showImage(image, data.src, data.srcset);
    card.querySelector('[data-catalog-placeholder]').hidden = !!data.src;
    // The theme has already limited WooCommerce price markup to its presentation tags.
    card.querySelector('[data-catalog-price]').innerHTML = data.price;
  }

  document.addEventListener('change', function (event) {
    if (event.target.hasAttribute('data-catalog-options')) updateVariant(event.target);
  });

  document.addEventListener('click', function (event) {
    var link = ancestor(event.target, 'data-catalog-link');
    if (link && navigator.standalone && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) {
      // Old iOS opens normal anchors in Safari when launched from the Home Screen.
      event.preventDefault();
      window.location.assign(link.href);
    }
  });

  var menu = document.querySelector('.catalog-nav');
  var active = menu.querySelector('[aria-current="page"]');
  if (active && active.getBoundingClientRect().right > menu.getBoundingClientRect().right) {
    menu.scrollLeft += active.getBoundingClientRect().right - menu.getBoundingClientRect().right + 12;
  }
}());
