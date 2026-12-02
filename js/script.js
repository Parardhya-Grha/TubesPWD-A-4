document.addEventListener('DOMContentLoaded', function () {
  // Scroll arrow for carousel
  var carousels = document.querySelectorAll('.carousel');
  Array.prototype.forEach.call(carousels, function (carousel) {
    var track = carousel.querySelector('.carousel__track');

    function step() {
      var first = track.firstElementChild;
      return (first ? first.getBoundingClientRect().width : 255) + 15;
    }

    carousel.querySelector('.carousel__btn--prev').addEventListener('click', function () {
      track.scrollBy({ left: -step(), behavior: 'smooth' });
    });
    carousel.querySelector('.carousel__btn--next').addEventListener('click', function () {
      track.scrollBy({ left: step(), behavior: 'smooth' });
    });
  });

  var header = document.querySelector('.header');
  var notifWrap = document.getElementById('notif-wrap');
  var notifToggle = document.getElementById('notif-toggle');
  var notifPanel = document.getElementById('notif-panel');
  var notifBadge = document.getElementById('notif-badge');
  var notifList = document.getElementById('notif-list');
  var notifMarkAll = document.getElementById('notif-mark-all');
  var notifCsrfEl = document.getElementById('notif-csrf');

  window.addEventListener('scroll', function () {
    if (notifPanel && notifPanel.classList.contains('is-open')) {
      return;
    }
    var y = window.scrollY;
    // hide after scrolling down past 100px, show again on any scroll up
    header.classList.toggle('header--hidden', y > 100);
  }, { passive: true });

  // Scroll linked product or rental card into center view and highlight it briefly
  if (window.location.search.indexOf('highlight=') !== -1 &&
      window.location.hash &&
      /^#(product|rental)-\d+$/.test(window.location.hash)) {
    var targetCard = document.querySelector(window.location.hash);
    if (targetCard) {
      targetCard.classList.add('is-highlighted');
      if (targetCard.scrollIntoView) {
        setTimeout(function () {
          targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 120);
      }
      setTimeout(function () {
        targetCard.classList.remove('is-highlighted');
      }, 2000);
    }
  }

  function updateNotifBadge(unreadCount) {
    var count = Number(unreadCount) || 0;
    if (notifBadge) {
      notifBadge.textContent = count > 99 ? '99+' : String(count);
      notifBadge.className = count > 0 ? 'cart__badge notif__badge' : 'cart__badge notif__badge is-empty';
    }
    if (notifMarkAll) {
      notifMarkAll.className = count > 0 ? 'notif-panel__mark-all' : 'notif-panel__mark-all is-disabled';
    }
  }

  function buildNotifItemNode(item) {
    var link = document.createElement('a');
    link.href = item.link_url || '#';
    link.className = item.is_unread ? 'notif-item is-unread' : 'notif-item';
    link.setAttribute('data-notif-id', String(item.id_notification));
    link.setAttribute('data-notif-unread', item.is_unread ? '1' : '0');
    if (item.created_at) {
      link.setAttribute('title', item.created_at);
    }

    var top = document.createElement('span');
    top.className = 'notif-item__top';

    var title = document.createElement('span');
    title.className = 'notif-item__title';
    title.textContent = item.title || '';

    var time = document.createElement('span');
    time.className = 'notif-item__time';
    time.textContent = item.time_label || '';

    top.appendChild(title);
    top.appendChild(time);

    var msg = document.createElement('span');
    msg.className = 'notif-item__msg';
    msg.textContent = item.message || '';

    link.appendChild(top);
    link.appendChild(msg);
    return link;
  }

  function renderNotificationList(items) {
    if (!notifList) {
      return;
    }

    var existing = notifList.querySelectorAll('.notif-item');
    Array.prototype.forEach.call(existing, function (node) {
      notifList.removeChild(node);
    });

    var emptyEl = document.getElementById('notif-empty');
    if (!emptyEl) {
      emptyEl = document.createElement('div');
      emptyEl.id = 'notif-empty';
      emptyEl.className = 'notif-empty';
      emptyEl.textContent = 'Belum ada notifikasi.';
      notifList.appendChild(emptyEl);
    }

    if (!Array.isArray(items) || items.length === 0) {
      emptyEl.className = 'notif-empty';
      return;
    }

    emptyEl.className = 'notif-empty is-hidden';
    items.forEach(function (item) {
      notifList.insertBefore(buildNotifItemNode(item), emptyEl);
    });
  }

  function refreshNotifications() {
    if (!window.fetch) {
      return Promise.resolve();
    }
    return fetch('notification_action.php?action=list', {
      method: 'GET',
      credentials: 'same-origin'
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data && data.ok) {
          updateNotifBadge(data.unreadCount);
          renderNotificationList(data.notifications);
        }
      })
      .catch(function () {});
  }

  window.CampRentNotifications = {
    refresh: refreshNotifications
  };

  function closeNotifPanel() {
    if (!notifPanel) {
      return;
    }
    notifPanel.className = 'notif-panel';
    notifPanel.setAttribute('aria-hidden', 'true');
  }

  function openNotifPanel() {
    if (!notifPanel) {
      return;
    }
    notifPanel.className = 'notif-panel is-open';
    notifPanel.setAttribute('aria-hidden', 'false');
    refreshNotifications();
  }

  if (notifToggle && notifPanel) {
    notifToggle.addEventListener('click', function (event) {
      event.stopPropagation();
      if (notifPanel.classList.contains('is-open')) {
        closeNotifPanel();
      } else {
        openNotifPanel();
      }
    });

    notifPanel.addEventListener('click', function (event) {
      event.stopPropagation();
    });

    document.addEventListener('click', function (event) {
      if (notifWrap && !notifWrap.contains(event.target)) {
        closeNotifPanel();
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        closeNotifPanel();
      }
    });
  }

  if (notifMarkAll) {
    notifMarkAll.addEventListener('click', function () {
      if (notifMarkAll.classList.contains('is-disabled')) {
        return;
      }
      var csrf = notifCsrfEl ? notifCsrfEl.value : '';
      var fd = new FormData();
      fd.append('csrf', csrf);
      fd.append('action', 'mark_all_read');

      fetch('notification_action.php', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin'
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (data && data.ok) {
            updateNotifBadge(data.unreadCount);
            renderNotificationList(data.notifications);
          }
        });
    });
  }

  if (notifList) {
    notifList.addEventListener('click', function (event) {
      var target = event.target;
      while (target && target !== notifList && !target.classList.contains('notif-item')) {
        target = target.parentNode;
      }
      if (!target || target === notifList) {
        return;
      }

      var isUnread = target.getAttribute('data-notif-unread') === '1';
      var notifId = target.getAttribute('data-notif-id');
      var href = target.getAttribute('href');

      if (!isUnread || !notifId || !window.fetch) {
        closeNotifPanel();
        return;
      }

      event.preventDefault();
      target.className = 'notif-item';
      target.setAttribute('data-notif-unread', '0');

      var csrf = notifCsrfEl ? notifCsrfEl.value : '';
      var fd = new FormData();
      fd.append('csrf', csrf);
      fd.append('action', 'mark_read');
      fd.append('id_notification', notifId);

      fetch('notification_action.php', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        keepalive: true
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (data && data.ok) {
            updateNotifBadge(data.unreadCount);
          }
        })
        .catch(function () {})
        .then(function () {
          closeNotifPanel();
          if (href && href !== '#') {
            window.location.href = href;
          }
        });
    });
  }
});
