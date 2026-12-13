// Общая страница «Расписание алтарников»: службы по дням и отметки «Приду».
// Только ES2017 и textContent для данных — ради старых телефонов и безопасности.
(function () {
  'use strict';

  var STORE_KEY = 'rs_person';
  var REFRESH_MS = 60000;
  var RETRY_MS = 10000;

  var state = { services: [], people: [] };
  var loaded = false;
  var me = loadMe();
  var pendingServiceId = null;
  var busy = {};
  var mutations = 0; // сколько отметок завершилось — чтобы отбросить устаревший ответ state
  var timer = null;
  var toastTimer = null;
  var lastFocus = null;

  var el = {
    me: document.getElementById('me'),
    net: document.getElementById('net'),
    list: document.getElementById('list'),
    toast: document.getElementById('toast'),
    srStatus: document.getElementById('sr-status'),
    who: document.getElementById('who'),
    whoTitle: document.getElementById('who-title'),
    whoSub: document.getElementById('who-sub'),
    whoList: document.getElementById('who-list'),
    whoEmpty: document.getElementById('who-empty'),
    whoMissing: document.getElementById('who-missing'),
    whoCancel: document.getElementById('who-cancel')
  };

  // ---------- «Кто я» в браузере ----------

  function loadMe() {
    try {
      var v = JSON.parse(localStorage.getItem(STORE_KEY));
      if (v && typeof v.id === 'number' && typeof v.name === 'string') return v;
    } catch (e) { /* нет доступа к хранилищу или мусор */ }
    return null;
  }

  function saveMe(person) {
    me = { id: person.id, name: person.name };
    try { localStorage.setItem(STORE_KEY, JSON.stringify(me)); } catch (e) { /* приватный режим */ }
    renderHeader();
  }

  function clearMe() {
    me = null;
    try { localStorage.removeItem(STORE_KEY); } catch (e) { /* ignore */ }
    renderHeader();
  }

  // ---------- Сервер ----------

  async function api(method, action, body) {
    var opts = { method: method, headers: {}, cache: 'no-store', credentials: 'same-origin' };
    if (body) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    var res;
    try {
      res = await fetch('../api.php?action=' + encodeURIComponent(action), opts);
    } catch (e) {
      var netErr = new Error('Нет связи. Проверьте интернет и попробуйте ещё раз.');
      netErr.code = 'network';
      throw netErr;
    }
    var data = null;
    try { data = await res.json(); } catch (e) { /* не JSON */ }
    if (!res.ok || !data) {
      var err = new Error((data && data.message) || 'Ошибка сервера, попробуйте ещё раз');
      err.code = (data && data.error) || 'server_error';
      throw err;
    }
    return data;
  }

  async function loadState() {
    clearTimeout(timer);
    var startedAt = mutations;
    try {
      var data = await api('GET', 'state');
      if (startedAt !== mutations) {
        // Пока список грузился, человек успел отметиться — этот ответ устарел.
        loadState();
        return;
      }
      state.services = data.services;
      state.people = data.people;
      loaded = true;
      el.net.hidden = true;
      if (me && !state.people.some(function (p) { return p.id === me.id; })) clearMe();
      if (me) syncMyName();
      renderList();
      if (!el.who.hidden) renderWhoList();
      timer = setTimeout(loadState, REFRESH_MS);
    } catch (e) {
      el.net.textContent = e.code === 'network' ? 'Нет связи, пробуем снова…' : e.message;
      el.net.hidden = false;
      if (!loaded) renderMessage('Не удалось загрузить расписание.');
      timer = setTimeout(loadState, RETRY_MS);
    }
  }

  function syncMyName() {
    for (var i = 0; i < state.people.length; i++) {
      if (state.people[i].id === me.id && state.people[i].name !== me.name) {
        saveMe(state.people[i]);
        return;
      }
    }
  }

  // ---------- Расписание по дням ----------

  function findService(id) {
    for (var i = 0; i < state.services.length; i++) {
      if (state.services[i].id === id) return state.services[i];
    }
    return null;
  }

  function isMine(service) {
    return !!me && service.attendees.some(function (a) { return a.id === me.id; });
  }

  function make(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }

  function renderMessage(text) {
    el.list.textContent = '';
    el.list.appendChild(make('p', 'empty', text));
  }

  function renderList() {
    if (!state.services.length) {
      renderMessage('Пока служб в расписании нет. Загляните позже.');
      return;
    }
    el.list.textContent = '';
    var currentDay = null;
    var section = null;
    state.services.forEach(function (s) {
      if (s.day !== currentDay) {
        currentDay = s.day;
        section = make('section', 'day');
        var ornament = make('div', 'ornament');
        ornament.setAttribute('aria-hidden', 'true');
        ornament.appendChild(make('i'));
        section.appendChild(ornament);
        var title = make('h2', 'day-title');
        if (s.relative) title.appendChild(make('span', 'day-badge', s.relative));
        title.appendChild(make('span', 'day-name', s.day_label));
        section.appendChild(title);
        el.list.appendChild(section);
      }
      section.appendChild(renderCard(s));
    });
  }

  function renderCard(s) {
    var mine = isMine(s);
    var card = make('article', 'card' + (mine ? ' card-mine' : '') + (s.locked ? ' card-locked' : '') + (s.finished ? ' card-finished' : ''));
    card.setAttribute('data-id', String(s.id));

    var head = make('div', 'svc-head');
    head.appendChild(make('span', 'time', s.time_label));
    head.appendChild(make('h3', 'title', s.title));
    card.appendChild(head);
    if (s.note) card.appendChild(make('p', 'note', s.note));
    if (s.color) {
      // Цвет праздника: полоса и оттенок карточки + подпись (смысл не только в цвете).
      card.classList.add('has-color');
      card.style.setProperty('--c', s.color.color);
      card.style.setProperty('--tint', s.color.tint);
      card.appendChild(make('p', 'color-label', s.color.name));
    }

    var who = make('p', 'who');
    if (s.attendees.length) {
      who.appendChild(make('span', 'count-label', 'Придут: '));
      who.appendChild(make('strong', 'count', String(s.attendees.length)));
      who.appendChild(document.createTextNode(' — '));
      var names = make('span', 'names');
      s.attendees.forEach(function (a, i) {
        if (i > 0) names.appendChild(document.createTextNode(', '));
        names.appendChild(make(me && a.id === me.id ? 'b' : 'span', '', a.name));
      });
      who.appendChild(names);
    } else {
      who.textContent = 'Пока никто не отметился';
      who.className = 'who muted';
    }
    card.appendChild(who);

    var btn = make('button', 'btn btn-attend ' + (mine ? 'btn-primary' : 'btn-outline'));
    setAttendLabel(btn, mine ? 'Вы придёте' : 'Приду', mine);
    btn.type = 'button';
    btn.setAttribute('aria-pressed', mine ? 'true' : 'false');
    btn.setAttribute('data-id', String(s.id));
    if (s.locked) {
      btn.disabled = true;
      if (s.finished) {
        setAttendLabel(btn, mine ? 'Служба прошла, вы были отмечены' : 'Служба прошла', mine);
      } else {
        setAttendLabel(btn, mine ? 'Вы отмечены, служба идёт' : 'Служба уже началась', mine);
      }
    } else if (busy[s.id]) {
      btn.disabled = true;
      btn.classList.add('is-busy');
    }
    card.appendChild(btn);
    if (mine && !s.locked) {
      var hint = make('p', 'undo-hint', 'Передумали? Нажмите ещё раз, чтобы снять отметку.');
      hint.id = 'undo-' + s.id;
      btn.setAttribute('aria-describedby', hint.id);
      card.appendChild(hint);
    }
    return card;
  }

  // Галочка видна глазами, но не зачитывается программой чтения с экрана.
  function setAttendLabel(btn, text, check) {
    btn.textContent = '';
    if (check) {
      var mark = make('span', 'check', '✓');
      mark.setAttribute('aria-hidden', 'true');
      btn.appendChild(mark);
    }
    btn.appendChild(document.createTextNode(text));
  }

  // Короткое сообщение для незрячих: программа чтения с экрана произнесёт его после нажатия.
  function announce(text) {
    el.srStatus.textContent = '';
    setTimeout(function () { el.srStatus.textContent = text; }, 50);
  }

  function serviceTitleForSpeech(s) {
    return s.title + ', ' + s.day_label.charAt(0).toLowerCase() + s.day_label.slice(1) + ', ' + s.time_label;
  }

  function replaceCard(id) {
    var s = findService(id);
    var old = el.list.querySelector('article[data-id="' + id + '"]');
    if (!s || !old) return;
    var hadFocus = document.activeElement && old.contains(document.activeElement);
    var fresh = renderCard(s);
    old.parentNode.replaceChild(fresh, old);
    if (hadFocus) fresh.querySelector('button').focus();
  }

  function updateService(service) {
    for (var i = 0; i < state.services.length; i++) {
      if (state.services[i].id === service.id) {
        state.services[i] = service;
        return;
      }
    }
  }

  async function toggle(id) {
    var s = findService(id);
    if (!s || s.locked || busy[id]) return;
    if (!me) {
      pendingServiceId = id;
      openWho();
      return;
    }
    var attending = !isMine(s);
    busy[id] = true;
    replaceCard(id);
    try {
      var data = await api('POST', 'attend', { service_id: id, person_id: me.id, attending: attending });
      mutations++;
      updateService(data.service);
      announce(attending
        ? 'Вы записаны: придёте на ' + serviceTitleForSpeech(data.service) + '.'
        : 'Отметка снята: ' + serviceTitleForSpeech(data.service) + '.');
    } catch (e) {
      if (e.code === 'person_not_found') {
        clearMe();
        pendingServiceId = id;
        openWho();
      } else {
        showToast(e.message);
      }
      if (e.code === 'service_not_found' || e.code === 'service_locked' || e.code === 'person_not_found') {
        busy[id] = false;
        loadState();
        return;
      }
    }
    busy[id] = false;
    replaceCard(id);
  }

  // ---------- Шапка и уведомления ----------

  function renderHeader() {
    if (me) {
      el.me.hidden = false;
      el.me.textContent = '';
      el.me.appendChild(document.createTextNode('Вы — '));
      el.me.appendChild(make('b', '', me.name));
      el.me.appendChild(make('span', 'me-change', 'Сменить'));
      el.me.setAttribute('aria-label', 'Вы отмечаетесь как ' + me.name + '. Сменить');
    } else {
      el.me.hidden = true;
    }
  }

  function showToast(text) {
    el.toast.textContent = text;
    el.toast.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.toast.hidden = true; }, 6000);
  }

  // ---------- «Кто вы?» ----------

  function openWho() {
    lastFocus = document.activeElement;
    renderWhoList();
    el.who.hidden = false;
    document.body.classList.add('modal-open');
    el.whoTitle.focus();
  }

  function closeWho() {
    el.who.hidden = true;
    document.body.classList.remove('modal-open');
    pendingServiceId = null;
    if (lastFocus && document.body.contains(lastFocus)) lastFocus.focus();
  }

  function renderWhoList() {
    var empty = state.people.length === 0;
    el.whoList.textContent = '';
    state.people.forEach(function (p) {
      var li = make('li');
      var b = make('button', 'btn btn-person' + (me && me.id === p.id ? ' is-me' : ''), p.name);
      b.type = 'button';
      b.addEventListener('click', function () { choose(p); });
      li.appendChild(b);
      el.whoList.appendChild(li);
    });
    el.whoSub.hidden = empty;
    el.whoEmpty.hidden = !empty;
    el.whoMissing.hidden = empty;
    // Пока список не пришёл с сервера, «пуст» — неправда: человек решит, что его убрали.
    el.whoEmpty.textContent = loaded
      ? 'Список алтарников пока пуст. Попросите настоятеля добавить вас.'
      : 'Список алтарников ещё загружается. Подождите немного — если он не появится, проверьте интернет.';
  }

  function choose(person) {
    var target = pendingServiceId;
    saveMe(person);
    closeWho();
    renderList();
    if (target !== null) {
      var s = findService(target);
      if (s && !isMine(s)) toggle(target);
    }
  }

  // ---------- События ----------

  el.list.addEventListener('click', function (ev) {
    var btn = ev.target.closest ? ev.target.closest('button.btn-attend') : null;
    if (btn) toggle(Number(btn.getAttribute('data-id')));
  });
  el.me.addEventListener('click', function () {
    pendingServiceId = null;
    openWho();
  });
  el.whoCancel.addEventListener('click', closeWho);
  el.who.addEventListener('click', function (ev) {
    if (ev.target === el.who) closeWho();
  });
  document.addEventListener('keydown', function (ev) {
    if (!el.who.hidden && (ev.key === 'Escape' || ev.key === 'Esc')) closeWho();
  });
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible') loadState();
  });

  renderHeader();
  loadState();
})();
