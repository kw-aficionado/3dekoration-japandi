/* ES5 for the market iPad. Browsing, prices and category links also work without scripts. */
(function () {
  'use strict';

  var dialog = document.querySelector('[data-catalog-lightbox]');
  var enlarged = document.querySelector('[data-gallery-photo]');
  var closeButton = document.querySelector('[data-gallery-close]');
  var prev = document.querySelector('[data-gallery-prev]');
  var next = document.querySelector('[data-gallery-next]');
  var main = document.querySelector('.catalog-main');
  var header = document.querySelector('.catalog-bar');
  var opener = null;
  var photos = [];
  var current = 0;
  var scrollY = 0;

  function ancestor(element, attribute) {
    while (element && element.nodeType === 1) {
      if (element.hasAttribute(attribute)) return element;
      element = element.parentNode;
    }
    return null;
  }

  function showImage(image, data, sizes) {
    if (data.srcset) {
      image.setAttribute('sizes', sizes);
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
  }

  function updateVariant(select) {
    var card = ancestor(select, 'data-catalog-card');
    var data = JSON.parse(select.options[select.selectedIndex].getAttribute('data-display'));
    var image = card.querySelector('[data-catalog-image]');
    showImage(image, data, data.sizes);
    image.setAttribute('data-attachment-id', data.id);
    image.hidden = !data.src;
    card.querySelector('[data-catalog-placeholder]').hidden = !!data.src;
    card.querySelector('[data-catalog-zoom]').hidden = !data.src;
    // The theme has already limited WooCommerce price markup to its presentation tags.
    card.querySelector('[data-catalog-price]').innerHTML = data.price;
  }

  function addPhoto(list, photo) {
    var i;
    if (!photo.src) return;
    for (i = 0; i < list.length; i++) {
      if ((photo.id && String(list[i].id) === String(photo.id)) || list[i].src === photo.src) return;
    }
    list.push(photo);
  }

  function displayPhoto() {
    showImage(enlarged, photos[current], '100vw');
    document.querySelector('[data-gallery-count]').textContent = (current + 1) + ' af ' + photos.length;
    document.querySelector('[data-gallery-controls]').hidden = photos.length < 2;
    prev.disabled = current === 0;
    next.disabled = current === photos.length - 1;
  }

  function openGallery(button) {
    var card = ancestor(button, 'data-catalog-card');
    var thumbnail = card.querySelector('[data-catalog-image]');
    var attached = JSON.parse(button.getAttribute('data-gallery'));
    var select = card.querySelector('[data-catalog-options]');
    photos = [];
    addPhoto(photos, {
      id: Number(thumbnail.getAttribute('data-attachment-id')),
      src: thumbnail.getAttribute('src'),
      srcset: thumbnail.getAttribute('srcset'),
      alt: thumbnail.alt
    });
    if (select) addPhoto(photos, JSON.parse(select.options[0].getAttribute('data-display')));
    attached.forEach(function (photo) { addPhoto(photos, photo); });
    if (!photos.length) return;
    current = 0;
    opener = button;
    scrollY = window.pageYOffset;
    document.body.style.top = -scrollY + 'px';
    document.body.classList.add('catalog-gallery-open');
    document.getElementById('catalog-gallery-title').textContent = card.querySelector('h2').textContent;
    dialog.hidden = false;
    displayPhoto();
    closeButton.focus();
    main.setAttribute('aria-hidden', 'true');
    header.setAttribute('aria-hidden', 'true');
  }

  function closeGallery() {
    dialog.hidden = true;
    main.removeAttribute('aria-hidden');
    header.removeAttribute('aria-hidden');
    document.body.classList.remove('catalog-gallery-open');
    document.body.style.top = '';
    enlarged.removeAttribute('srcset');
    enlarged.removeAttribute('src');
    opener.focus();
    window.scrollTo(0, scrollY);
    opener = null;
    photos = [];
  }

  function movePhoto(offset) {
    var target = current + offset;
    if (target >= 0 && target < photos.length) {
      var previouslyFocused = document.activeElement;
      current = target;
      displayPhoto();
      if (previouslyFocused === next && next.disabled) prev.focus();
      if (previouslyFocused === prev && prev.disabled) next.focus();
    }
  }

  function keepFocus(event) {
    var last = !next.disabled ? next : (!prev.disabled ? prev : closeButton);
    if (event.shiftKey && document.activeElement === closeButton) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      closeButton.focus();
    }
  }

  document.addEventListener('change', function (event) {
    if (event.target.hasAttribute('data-catalog-options')) updateVariant(event.target);
  });

  document.addEventListener('click', function (event) {
    var zoom = ancestor(event.target, 'data-catalog-zoom');
    var link = ancestor(event.target, 'data-catalog-link');
    if (zoom) {
      openGallery(zoom);
    } else if (link && navigator.standalone && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) {
      // Old iOS opens normal anchors in Safari when launched from the Home Screen.
      event.preventDefault();
      window.location.assign(link.href);
    }
  });

  closeButton.addEventListener('click', closeGallery);
  prev.addEventListener('click', function () { movePhoto(-1); });
  next.addEventListener('click', function () { movePhoto(1); });

  document.addEventListener('keydown', function (event) {
    if (!opener) return;
    if (event.keyCode === 9) {
      keepFocus(event);
    } else if (event.keyCode === 27) {
      event.preventDefault();
      closeGallery();
    } else if (event.keyCode === 37 || event.keyCode === 39) {
      event.preventDefault();
      movePhoto(event.keyCode === 37 ? -1 : 1);
    }
  });

  var buttons = document.querySelectorAll('[data-catalog-zoom]');
  var i;
  for (i = 0; i < buttons.length; i++) {
    buttons[i].hidden = !ancestor(buttons[i], 'data-catalog-card').querySelector('[data-catalog-image]').getAttribute('src');
  }

  var menu = document.querySelector('.catalog-nav');
  var active = menu.querySelector('[aria-current="page"]');
  if (active && active.getBoundingClientRect().right > menu.getBoundingClientRect().right) {
    menu.scrollLeft += active.getBoundingClientRect().right - menu.getBoundingClientRect().right + 12;
  }
}());
