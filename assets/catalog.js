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

  function updateVariant(select) {
    var card = ancestor(select, 'data-catalog-card');
    var data = JSON.parse(select.options[select.selectedIndex].getAttribute('data-display'));
    var image = card.querySelector('[data-catalog-image]');
    if (data.srcset) {
      image.setAttribute('sizes', data.sizes);
      image.setAttribute('srcset', data.srcset);
    } else {
      image.removeAttribute('sizes');
      image.removeAttribute('srcset');
    }
    image.alt = data.alt;
    if (data.src) {
      image.src = data.src;
    } else {
      image.removeAttribute('src');
    }
    image.hidden = !data.src;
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
