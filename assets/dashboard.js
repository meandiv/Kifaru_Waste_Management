(function () {
  var layout = document.querySelector('[data-dashboard-layout]');
  if (!layout) return;

  var collapseButton = layout.querySelector('[data-sidebar-collapse]');
  var mobileButton = layout.querySelector('[data-sidebar-mobile-toggle]');
  var mobileCloseButtons = layout.querySelectorAll('[data-sidebar-mobile-close]');
  var backdrop = layout.querySelector('[data-sidebar-backdrop]');
  var storageKey = 'kifaru-dashboard-sidebar-collapsed';
  var collapsed = localStorage.getItem(storageKey) === 'true';
  var navSections = Array.prototype.slice.call(layout.querySelectorAll('.nav-section'));
  var previousBodyOverflow = document.body.style.overflow;

  function setCollapsed(value) {
    collapsed = value;
    layout.classList.toggle('sidebar-collapsed', collapsed);
    if (collapseButton) {
      collapseButton.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      collapseButton.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
      collapseButton.title = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
      var collapseIcon = collapseButton.querySelector('[data-sidebar-collapse-icon]');
      if (collapseIcon) collapseIcon.textContent = collapsed ? '›' : '‹';
    }
    localStorage.setItem(storageKey, collapsed ? 'true' : 'false');
  }

  function setMobileOpen(value) {
    layout.classList.toggle('mobile-sidebar-open', value);
    if (mobileButton) mobileButton.setAttribute('aria-expanded', value ? 'true' : 'false');
    document.body.style.overflow = value ? 'hidden' : previousBodyOverflow;
    if (value) {
      var firstItem = layout.querySelector('.app-sidebar .nav-link');
      if (firstItem) firstItem.focus();
    } else if (mobileButton) {
      mobileButton.focus();
    }
  }

  setCollapsed(collapsed);
  navSections.forEach(function (section) {
    if (section.querySelector('.nav-link[aria-current="page"]')) section.open = true;
    section.addEventListener('toggle', function () {
      if (!section.open) return;
      navSections.forEach(function (otherSection) {
        if (otherSection !== section) otherSection.open = false;
      });
    });
  });

  var iconPaths = {
    grid: ['M3 3h7v7H3z', 'M14 3h7v7h-7z', 'M14 14h7v7h-7z', 'M3 14h7v7H3z'],
    route: ['M3 6h11v12H3z', 'M14 10h4l3 3v5h-7z', 'M7 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4z', 'M18 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4z'],
    clipboard: ['M9 5H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-4', 'M9 3h6v4H9z', 'M8 12h8', 'M8 16h8'],
    clock: ['M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z', 'M12 6v6l4 2'],
    users: ['M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2', 'M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z', 'M20 8v6', 'M23 11h-6'],
    truck: ['M3 6h11v12H3z', 'M14 10h4l3 3v5h-7z', 'M7 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4z', 'M18 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4z'],
    support: ['M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z', 'M9.5 9a2.5 2.5 0 0 1 5 0c0 1.7-2.5 2-2.5 4', 'M12 17h.01'],
    phone: ['M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.4 19.4 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7l.5 3.1a2 2 0 0 1-.6 1.7L7.1 10.4a16 16 0 0 0 6 6l1.9-1.9a2 2 0 0 1 1.7-.6l3.1.5a2 2 0 0 1 1.7 2z'],
    money: ['M12 2v20', 'M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6'],
    receipt: ['M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1z', 'M8 8h8', 'M8 12h8', 'M8 16h5'],
    card: ['M2 7h20v13H2z', 'M2 11h20', 'M6 16h4'],
    settings: ['M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z', 'M12 2v3', 'M12 19v3', 'M4.9 4.9l2.1 2.1', 'M17 17l2.1 2.1', 'M2 12h3', 'M19 12h3', 'M4.9 19.1l2.1-2.1', 'M17 7l2.1-2.1'],
    building: ['M3 21h18', 'M5 21V5l7-3v19', 'M19 21V9l-7-4', 'M9 9v.01', 'M9 13v.01', 'M9 17v.01', 'M15 13v.01', 'M15 17v.01'],
    package: ['M21 8a2 2 0 0 0-1-1.7l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.7l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.7z', 'M3.3 7 12 12l8.7-5', 'M12 22V12', 'M7.5 4.5l9 5'],
    pin: ['M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0z', 'M12 10a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z'],
    gauge: ['M20 13a8 8 0 1 0-16 0', 'M12 13l4-4', 'M12 21v-1', 'M4.9 18H6', 'M18 18h1.1'],
    history: ['M3 12a9 9 0 1 0 2.6-6.4L3 8', 'M3 3v5h5', 'M12 7v5l3 2'],
    chart: ['M3 3v18h18', 'M18 17V9', 'M13 17V5', 'M8 17v-3'],
    user: ['M20 21a8 8 0 0 0-16 0', 'M12 13a4 4 0 1 0 0-8 4 4 0 0 0 0 8z'],
    plus: ['M12 5v14', 'M5 12h14'],
    lock: ['M5 11h14v10H5z', 'M8 11V7a4 4 0 0 1 8 0v4', 'M12 15v2'],
    alert: ['M10.3 3.9 2.5 17.4A2 2 0 0 0 4.2 20h15.6a2 2 0 0 0 1.7-2.6L13.7 3.9a2 2 0 0 0-3.4 0z', 'M12 9v4', 'M12 17h.01'],
    check: ['M20 6 9 17l-5-5'],
    credit: ['M20 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z', 'M16 3H6a2 2 0 0 0-2 2v2', 'M2 11h20'],
    logout: ['M10 17l5-5-5-5', 'M15 12H3', 'M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7']
  };
  var iconByText = {
    '▦': 'grid', '↻': 'route', 'RQ': 'clipboard', '◷': 'clock', 'TM': 'users', 'VH': 'truck',
    '?': 'support', '☎': 'phone', '$': 'money', 'IN': 'receipt', 'PM': 'card', 'CR': 'credit',
    '⚙': 'settings', 'AC': 'users', 'PR': 'building', 'SV': 'package', 'AR': 'pin', 'CP': 'gauge',
    'US': 'users', 'ST': 'support', 'LG': 'history', '▤': 'chart', '⌂': 'building', '+': 'plus',
    'ME': 'user', 'PW': 'lock', 'JB': 'clipboard', 'TD': 'clock', 'OK': 'check', '!': 'alert', '↪': 'logout',
    'CU': 'users', 'RP': 'chart', 'SC': 'clock', 'SP': 'support', 'RV': 'chart', 'OD': 'alert'
  };
  var iconByPage = {
    'index.php': 'grid', 'requests.php': 'clipboard', 'request-new.php': 'plus',
    'schedule.php': 'clock', 'teams.php': 'users', 'vehicles.php': 'truck', 'tickets.php': 'support',
    'call-list.php': 'phone', 'invoices.php': 'receipt', 'payments.php': 'card', 'credits.php': 'credit',
    'accounts.php': 'users', 'properties.php': 'building', 'services.php': 'package', 'areas.php': 'pin',
    'capacity.php': 'gauge', 'users.php': 'users', 'settings.php': 'settings', 'audit.php': 'history',
    'reports.php': 'chart', 'profile.php': 'user', 'contact.php': 'phone', 'report-issue.php': 'alert',
    'change-password.php': 'lock'
  };
  layout.querySelectorAll('.nav-icon,.metric-icon,.quick-actions > a > span').forEach(function (icon) {
    var parent = icon.closest('a,summary');
    var href = parent && parent.getAttribute('href');
    var page = href ? href.slice(href.lastIndexOf('/') + 1).split(/[?#]/)[0] : '';
    var name = iconByPage[page] || iconByText[icon.textContent.trim()];
    if (!name || !iconPaths[name]) return;

    var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    iconPaths[name].forEach(function (pathData) {
      var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
      path.setAttribute('d', pathData);
      svg.appendChild(path);
    });
    icon.replaceChildren(svg);
  });

  layout.querySelectorAll('.app-nav a').forEach(function (link) {
    if (!link.title) link.title = link.textContent.trim();
  });

  if (collapseButton) {
    collapseButton.addEventListener('click', function () {
      setCollapsed(!collapsed);
    });
  }
  if (mobileButton) mobileButton.addEventListener('click', function () {
    setMobileOpen(!layout.classList.contains('mobile-sidebar-open'));
  });
  mobileCloseButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      setMobileOpen(false);
    });
  });
  if (backdrop) backdrop.addEventListener('click', function () {
    setMobileOpen(false);
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && layout.classList.contains('mobile-sidebar-open')) {
      setMobileOpen(false);
    }
  });
  layout.querySelectorAll('.app-nav a').forEach(function (link) {
    link.addEventListener('click', function () {
      setMobileOpen(false);
    });
  });

  var search = layout.querySelector('[data-global-search]');
  if (search) {
    var input = search.querySelector('input[type="search"]');
    var results = search.querySelector('[data-search-results]');
    var endpoint = search.getAttribute('data-search-endpoint');
    var timer = null;

    function showResults() {
      results.hidden = false;
      input.setAttribute('aria-expanded', 'true');
    }

    function hideResults() {
      results.hidden = true;
      input.setAttribute('aria-expanded', 'false');
    }

    function renderResults(groups) {
      results.replaceChildren();
      if (!groups.length) {
        var empty = document.createElement('p');
        empty.className = 'search-empty';
        empty.textContent = 'No matches. Try a name, phone number or reference.';
        results.appendChild(empty);
        showResults();
        return;
      }

      groups.forEach(function (group) {
        var section = document.createElement('section');
        section.className = 'search-result-group';
        var heading = document.createElement('h2');
        heading.textContent = group.label;
        section.appendChild(heading);
        group.items.forEach(function (item) {
          var url = new URL(item.url, window.location.origin);
          if (url.origin !== window.location.origin) return;
          var link = document.createElement('a');
          link.className = 'search-result';
          link.href = url.href;
          var title = document.createElement('strong');
          title.textContent = item.title;
          var detail = document.createElement('span');
          detail.textContent = item.detail || '';
          link.append(title, detail);
          section.appendChild(link);
        });
        if (section.querySelector('.search-result')) results.appendChild(section);
      });

      if (!results.childElementCount) {
        var unavailable = document.createElement('p');
        unavailable.className = 'search-empty';
        unavailable.textContent = 'No matches for this account.';
        results.appendChild(unavailable);
      }
      showResults();
    }

    input.addEventListener('focus', showResults);
    input.addEventListener('input', function () {
      window.clearTimeout(timer);
      var query = input.value.trim();
      if (query.length < 2) {
        results.replaceChildren();
        var hint = document.createElement('p');
        hint.className = 'search-empty';
        hint.textContent = 'Search customers, requests, invoices, payments, vehicles or staff.';
        results.appendChild(hint);
        showResults();
        return;
      }

      results.replaceChildren();
      var loading = document.createElement('p');
      loading.className = 'search-empty';
      loading.textContent = 'Searching…';
      results.appendChild(loading);
      showResults();
      timer = window.setTimeout(function () {
        fetch(endpoint + '?q=' + encodeURIComponent(query), {
          credentials: 'same-origin',
          headers: { Accept: 'application/json' },
          cache: 'no-store'
        }).then(function (response) {
          if (!response.ok) throw new Error('Search request failed with status ' + response.status);
          return response.json();
        }).then(function (payload) {
          renderResults(payload.groups || []);
        }).catch(function (error) {
          console.error('Dashboard search failed.', error);
          results.replaceChildren();
          var message = document.createElement('p');
          message.className = 'search-empty';
          message.textContent = 'Search is temporarily unavailable. Try again.';
          results.appendChild(message);
          showResults();
        });
      }, 180);
    });

    input.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        input.blur();
        hideResults();
      } else if (event.key === 'Enter') {
        var first = results.querySelector('.search-result');
        if (first) {
          event.preventDefault();
          window.location.assign(first.href);
        }
      }
    });
    document.addEventListener('click', function (event) {
      if (!search.contains(event.target)) hideResults();
    });
    document.addEventListener('keydown', function (event) {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        input.focus();
        input.select();
      }
    });
  }

  var period = layout.querySelector('[data-period-select]');
  var customRange = layout.querySelector('[data-custom-range]');
  if (period && customRange) {
    var updateRangeVisibility = function () {
      customRange.hidden = period.value !== 'custom';
    };
    period.addEventListener('change', updateRangeVisibility);
    updateRangeVisibility();
  }
})();
