// assets/js/zovio-ai.js - ZOVIO AI Conversational Food Assistant
(function () {
  'use strict';
  var API_URL = 'api/zovio-ai.php';
  var isOpen = false;
  var initialized = false;
  var wizardState = {};

  // ─── DOM helpers ────────────────────────────────────────────
  function el(id) { return document.getElementById(id); }
  function msgs() { return el('zovioAiMessages'); }

  function scrollBottom() {
    var m = msgs();
    if (m) setTimeout(function () { m.scrollTop = m.scrollHeight; }, 50);
  }

  function mdBold(t) {
    return String(t || '')
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
      .replace(/\n/g, '<br>');
  }

  // ─── Message renderers ───────────────────────────────────────
  function appendBot(text, extra) {
    var m = msgs(); if (!m) return;
    var row = document.createElement('div');
    row.className = 'ai-msg-row bot';
    var bubble = document.createElement('div');
    bubble.className = 'ai-bubble';
    bubble.innerHTML = mdBold(text);
    row.appendChild(bubble);
    if (extra) row.appendChild(extra);
    m.appendChild(row);
    scrollBottom();
  }

  function appendUser(text) {
    var m = msgs(); if (!m) return;
    var row = document.createElement('div');
    row.className = 'ai-msg-row user';
    var bubble = document.createElement('div');
    bubble.className = 'ai-bubble';
    bubble.textContent = text;
    row.appendChild(bubble);
    m.appendChild(row);
    scrollBottom();
  }

  // Show typing dots, then after `delay`ms run callback
  function withTyping(delay, callback) {
    var m = msgs(); if (!m) return;
    var id = 'zt_' + Date.now();
    var row = document.createElement('div');
    row.className = 'ai-msg-row bot';
    row.id = id;
    row.innerHTML = '<div class="ai-typing"><span></span><span></span><span></span></div>';
    m.appendChild(row);
    scrollBottom();
    setTimeout(function () {
      var r = el(id); if (r) r.remove();
      callback();
    }, delay);
  }

  // ─── Chip button builder ─────────────────────────────────────
  function makeChips(items, onClick) {
    var wrap = document.createElement('div');
    wrap.className = 'ai-quick-replies';
    items.forEach(function (item) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'ai-chip-btn' + (item.p ? ' primary-cta' : '');
      btn.innerHTML = item.label;
      btn.onclick = function () {
        wrap.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
        onClick(item);
      };
      wrap.appendChild(btn);
    });
    return wrap;
  }

  // ─── WELCOME ────────────────────────────────────────────────
  function renderWelcome() {
    var m = msgs(); if (!m) return;
    m.innerHTML = '';
    wizardState = {};

    withTyping(500, function () {
      appendBot(
        'Hey there! 👋 I\'m **ZOVIO AI**, your personal food assistant.\n\nI\'ll ask you a few quick questions to find your perfect meal. Ready?',
        makeChips([
          { label: '🍽️ Yes, let\'s go!', p: true },
          { label: '💬 Just chat with me' },
          { label: '🎲 Surprise me!' }
        ], function (item) {
          appendUser(item.label);
          if (item.label.indexOf('Yes') !== -1)     { startMoodStep(); }
          else if (item.label.indexOf('chat') !== -1) { showFreeChat(); }
          else                                         { doSurprise(); }
        })
      );
    });
  }

  // ─── FREE CHAT ───────────────────────────────────────────────
  function showFreeChat() {
    withTyping(400, function () {
      appendBot(
        'Sure! Just tell me what you\'re craving, your mood, or your budget — anything works! 😊\n\nOr tap a quick example:',
        makeChips([
          { label: '😩 Tired, suggest dinner' },
          { label: '🌶️ Something spicy' },
          { label: '🍕 Pizza under Rs. 1000' },
          { label: '🍰 I want something sweet' },
          { label: '🍔 Burger craving!' },
          { label: '💰 Combo meal Rs. 1200', p: true }
        ], function (item) {
          var textMap = {
            '😩 Tired, suggest dinner':  'I am tired, suggest me dinner',
            '🌶️ Something spicy':        'I want something spicy',
            '🍕 Pizza under Rs. 1000':   'Pizza under Rs. 1000',
            '🍰 I want something sweet': 'I want something sweet',
            '🍔 Burger craving!':        'I am craving a burger',
            '💰 Combo meal Rs. 1200':    'Build me a complete combo meal under Rs. 1200'
          };
          doChat(textMap[item.label] || item.label);
        })
      );
      var inp = el('zovioAiInput');
      if (inp) inp.focus();
    });
  }

  // ─── STEP 1: MOOD ────────────────────────────────────────────
  function startMoodStep() {
    withTyping(500, function () {
      appendBot(
        'First — **how are you feeling right now?** 😊',
        makeChips([
          { label: '😊 Happy' },
          { label: '😔 Sad' },
          { label: '😴 Tired' },
          { label: '😤 Stressed' },
          { label: '🤩 Excited' },
          { label: '😋 Just Hungry', p: true },
          { label: '🎉 Celebrating' },
          { label: '🤷 No mood, just feed me!' }
        ], function (item) {
          appendUser(item.label);
          wizardState.mood = item.label.replace(/^[^\s]+\s/, '').toLowerCase();
          startBudgetStep(item.label);
        })
      );
    });
  }

  // ─── STEP 2: BUDGET ──────────────────────────────────────────
  function startBudgetStep(moodLabel) {
    var reactions = {
      'Happy':                   'Love that energy! 🎉',
      'Sad':                     'Comfort food coming right up! 🤗',
      'Tired':                   'Let me find something easy and delicious. 😴',
      'Stressed':                'Food always helps! Let\'s find something good. 💪',
      'Excited':                 'Let\'s make this meal special! 🤩',
      'Just Hungry':             'Okay okay, let\'s get you fed! 🍔',
      'Celebrating':             'Let\'s celebrate with great food! 🎊',
      'No mood, just feed me!':  'Haha, got it — food it is! 😄'
    };

    var key = moodLabel ? moodLabel.replace(/^[^\s]+\s/, '') : '';
    var reaction = reactions[key] || 'Got it!';

    withTyping(600, function () {
      var container = document.createElement('div');

      var chipWrap = makeChips([
        { label: 'Under Rs. 500' },
        { label: 'Rs. 500 – 800' },
        { label: 'Rs. 800 – 1200', p: true },
        { label: 'Rs. 1200 – 2000' },
        { label: 'Rs. 2000+' }
      ], function (item) {
        appendUser(item.label);
        var ranges = {
          'Under Rs. 500':   [0, 500],
          'Rs. 500 – 800':  [500, 800],
          'Rs. 800 – 1200': [800, 1200],
          'Rs. 1200 – 2000':[1200, 2000],
          'Rs. 2000+':      [2000, 10000]
        };
        var r = ranges[item.label] || [0, 1200];
        wizardState.budget_min = r[0];
        wizardState.budget_max = r[1];
        startTimingStep();
      });
      container.appendChild(chipWrap);

      // Custom budget row
      var customDiv = document.createElement('div');
      customDiv.className = 'ai-custom-budget mt-2';
      customDiv.innerHTML =
        '<div class="d-flex gap-2 align-items-center">' +
        '<input type="number" min="100" max="50000" class="form-control form-control-sm rounded-pill" ' +
        'placeholder="Or type amount e.g. 950" id="aiCustomBudgetInp" style="font-size:0.82rem;">' +
        '<button type="button" class="btn btn-sm btn-danger rounded-pill px-3 fw-bold" ' +
        'id="aiCustomBudgetBtn" style="font-size:0.8rem;">Go</button></div>';
      container.appendChild(customDiv);

      appendBot(reaction + '\n\n**What\'s your food budget?**', container);

      // Wire custom budget
      function submitCustom() {
        var inp = el('aiCustomBudgetInp');
        var val = inp ? parseFloat(inp.value) : 0;
        if (!val || val < 100) { if (inp) inp.classList.add('is-invalid'); return; }
        container.querySelectorAll('button, input').forEach(function (b) { b.disabled = true; });
        appendUser('My budget is Rs. ' + val);
        wizardState.budget_min = 0;
        wizardState.budget_max = val;
        startTimingStep();
      }

      var goBtn = el('aiCustomBudgetBtn');
      var inpEl = el('aiCustomBudgetInp');
      if (goBtn) goBtn.onclick = submitCustom;
      if (inpEl) inpEl.addEventListener('keydown', function (e) { if (e.key === 'Enter') submitCustom(); });
    });
  }

  // ─── STEP 3: TIMING ──────────────────────────────────────────
  function detectTiming() {
    var h = new Date().getHours();
    if (h >= 5  && h < 11) return 'Breakfast';
    if (h >= 11 && h < 16) return 'Lunch';
    if (h >= 16 && h < 19) return 'Evening Snack';
    if (h >= 19 && h < 23) return 'Dinner';
    return 'Late Night';
  }

  function startTimingStep() {
    var current = detectTiming();
    var timings = [
      { label: '🌅 Breakfast', val: 'Breakfast' },
      { label: '☀️ Lunch',     val: 'Lunch' },
      { label: '🌤️ Evening Snack', val: 'Evening Snack' },
      { label: '🌙 Dinner',    val: 'Dinner' },
      { label: '🌃 Late Night', val: 'Late Night' }
    ];

    // mark current as primary
    timings.forEach(function (t) { if (t.val === current) t.p = true; });

    withTyping(500, function () {
      appendBot(
        'Got it! 👍\n\nIt\'s **' + current + '** time right now — is that what you\'re ordering for?',
        makeChips(timings, function (item) {
          appendUser(item.label);
          wizardState.meal_timing = item.val;
          startCategoryStep();
        })
      );
    });
  }

  // ─── STEP 4: CATEGORY ────────────────────────────────────────
  function startCategoryStep() {
    withTyping(500, function () {
      appendBot(
        'Almost there! 🙌\n\n**What type of food are you craving?**',
        makeChips([
          { label: '🍛 Desi' },
          { label: '🍜 Chinese' },
          { label: '🍔 Burgers' },
          { label: '🌮 Fast Food' },
          { label: '🔥 BBQ' },
          { label: '🥪 Sandwiches' },
          { label: '🍕 Pizza' },
          { label: '🧁 Desserts' },
          { label: '🥤 Drinks' },
          { label: '🎲 Surprise Me!', p: true }
        ], function (item) {
          appendUser(item.label);
          wizardState.category = item.label.replace(/^[^\s]+\s/, '');
          if (item.label.indexOf('Surprise') !== -1) {
            doWizardSubmit();
          } else {
            startPrefsStep();
          }
        })
      );
    });
  }

  // ─── STEP 5: QUICK PREFS ─────────────────────────────────────
  function startPrefsStep() {
    withTyping(400, function () {
      var box = document.createElement('div');
      box.className = 'ai-prefs-box';
      box.innerHTML =
        '<div class="mb-2">' +
          '<div class="small fw-bold mb-1">🌶️ Spice level?</div>' +
          '<div class="d-flex gap-1 flex-wrap">' +
            '<button type="button" class="ai-chip-btn active" data-spice="any">Any</button>' +
            '<button type="button" class="ai-chip-btn" data-spice="mild">Mild</button>' +
            '<button type="button" class="ai-chip-btn" data-spice="spicy">Spicy 🌶️</button>' +
          '</div>' +
        '</div>' +
        '<div class="mb-2">' +
          '<div class="small fw-bold mb-1">🍽️ Meal style?</div>' +
          '<div class="d-flex gap-1 flex-wrap">' +
            '<button type="button" class="ai-chip-btn active" data-style="single">Single Dish</button>' +
            '<button type="button" class="ai-chip-btn" data-style="combo">Full Combo 🍱</button>' +
          '</div>' +
        '</div>' +
        '<div class="form-check form-switch mb-3">' +
          '<input class="form-check-input" type="checkbox" id="aiVegSwitch">' +
          '<label class="form-check-label small" for="aiVegSwitch">🥗 Vegetarian only</label>' +
        '</div>' +
        '<div class="d-flex gap-2">' +
          '<button type="button" id="aiPrefsGo" class="btn btn-sm btn-danger rounded-pill flex-grow-1 fw-bold">' +
            '<i class="bi bi-stars me-1"></i> Show My Recommendations!' +
          '</button>' +
          '<button type="button" id="aiPrefsSkip" class="btn btn-sm btn-light border rounded-pill px-3" style="font-size:0.8rem;">Skip</button>' +
        '</div>';

      // spice toggle
      box.querySelectorAll('[data-spice]').forEach(function (b) {
        b.onclick = function () {
          box.querySelectorAll('[data-spice]').forEach(function (x) { x.classList.remove('active'); });
          b.classList.add('active');
          wizardState.spice = b.getAttribute('data-spice');
        };
      });
      // style toggle
      box.querySelectorAll('[data-style]').forEach(function (b) {
        b.onclick = function () {
          box.querySelectorAll('[data-style]').forEach(function (x) { x.classList.remove('active'); });
          b.classList.add('active');
          wizardState.order_style = b.getAttribute('data-style');
        };
      });

      function lockAndSubmit(skipMsg) {
        box.querySelectorAll('button, input').forEach(function (el) { el.disabled = true; });
        wizardState.diet = (box.querySelector('#aiVegSwitch') || {}).checked ? 'veg' : 'any';
        appendUser(skipMsg);
        doWizardSubmit();
      }

      box.querySelector('#aiPrefsGo').onclick    = function () { lockAndSubmit('Show my recommendations!'); };
      box.querySelector('#aiPrefsSkip').onclick   = function () { lockAndSubmit('Skip'); };

      appendBot('One last thing — any quick preferences? (Optional)', box);
    });
  }

  // ─── API: WIZARD SUBMIT ──────────────────────────────────────
  function doWizardSubmit() {
    withTyping(300, function () {
      appendBot('Perfect! Searching our live menu for you… 🔍');
      withTyping(900, function () {
        var payload = {
          action:       'wizard_recommend',
          local_hour:   new Date().getHours(),
          mood:         wizardState.mood        || '',
          budget_min:   wizardState.budget_min  || 0,
          budget_max:   wizardState.budget_max  || 0,
          meal_timing:  wizardState.meal_timing || detectTiming(),
          category:     wizardState.category   || '',
          diet:         wizardState.diet        || 'any',
          spice:        wizardState.spice       || 'any',
          avoid:        '',
          meal_size:    'any',
          order_style:  wizardState.order_style || 'single'
        };
        callApi(payload, renderResults);
      });
    });
  }

  // ─── API: FREE CHAT ──────────────────────────────────────────
  function doChat(text) {
    if (!text.trim()) return;
    appendUser(text);
    var inp = el('zovioAiInput'); if (inp) inp.value = '';

    withTyping(800, function () {
      callApi({ action: 'chat', message: text, local_hour: new Date().getHours() }, renderResults);
    });
  }

  // ─── API: SURPRISE ───────────────────────────────────────────
  function doSurprise() {
    appendUser('🎲 Surprise me!');
    withTyping(700, function () {
      callApi({
        action:     'surprise',
        budget_max: wizardState.budget_max || 0,
        local_hour: new Date().getHours()
      }, renderResults);
    });
  }

  // ─── Generic fetch ───────────────────────────────────────────
  function callApi(payload, callback) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', API_URL, true);
    xhr.setRequestHeader('Content-Type', 'application/json');
    xhr.onreadystatechange = function () {
      if (xhr.readyState !== 4) return;
      try {
        var data = JSON.parse(xhr.responseText);
        callback(data);
      } catch (e) {
        callback({ success: false, reply: 'Could not reach the menu server. Please try again.' });
      }
    };
    xhr.onerror = function () {
      callback({ success: false, reply: 'Network error. Please check your connection.' });
    };
    xhr.send(JSON.stringify(payload));
  }

  // ─── RENDER RESULTS ──────────────────────────────────────────
  function renderResults(data) {
    if (!data || !data.success) {
      appendBot(data && data.reply ? data.reply : "Hmm, couldn't find matches. Try a different budget or craving? 🤔");
      showFollowUps();
      return;
    }

    // Reply text
    appendBot(data.reply);

    var container = document.createElement('div');

    // Combo card
    if (data.combo && data.combo.items && data.combo.items.length) {
      var c = data.combo;
      var cc = document.createElement('div');
      cc.className = 'ai-combo-card';
      var itemsHtml = c.items.map(function (ci) {
        return '<div class="d-flex justify-content-between align-items-center small border-bottom pb-1 mb-1">' +
          '<div class="d-flex align-items-center gap-2">' +
          '<img src="' + ci.image_url + '" style="width:28px;height:28px;border-radius:6px;object-fit:cover;" onerror="this.src=\'https://via.placeholder.com/40?text=Food\'">' +
          '<div><span class="badge bg-light text-dark border" style="font-size:0.6rem;">' + (ci.combo_slot || 'Item') + '</span>' +
          '<strong class="d-block" style="font-size:0.76rem;">' + ci.name + '</strong></div></div>' +
          '<strong class="text-danger" style="font-size:0.78rem;">Rs. ' + Number(ci.price).toLocaleString() + '</strong></div>';
      }).join('');
      cc.innerHTML =
        '<div class="d-flex justify-content-between align-items-center mb-2">' +
          '<strong class="small text-danger"><i class="bi bi-stars me-1"></i>Smart Combo Built For You</strong>' +
          '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Budget Fit!</span>' +
        '</div>' +
        itemsHtml +
        '<div class="d-flex justify-content-between small fw-bold pt-1 mt-1">' +
          '<span>Total:</span><span class="text-danger">Rs. ' + Number(c.total_price).toLocaleString() + '</span>' +
        '</div>' +
        '<div class="text-success mb-2" style="font-size:0.72rem;">Rs. ' + Number(c.remaining_budget).toLocaleString() + ' saved from Rs. ' + Number(c.budget).toLocaleString() + ' budget</div>' +
        '<button type="button" class="btn btn-sm btn-danger w-100 rounded-pill fw-bold ai-add-combo">' +
          '<i class="bi bi-cart-plus-fill me-1"></i> Add Combo to Cart</button>';
      cc.querySelector('.ai-add-combo').onclick = function () {
        c.items.forEach(function (i) { addToCart(i, false); });
        openCart();
      };
      container.appendChild(cc);
    }

    // Dish cards
    if (data.dishes && data.dishes.length) {
      data.dishes.forEach(function (dish) {
        var card = document.createElement('div');
        card.className = 'ai-dish-card p-2';
        card.innerHTML =
          '<div class="d-flex gap-2 align-items-start">' +
            '<img src="' + dish.image_url + '" class="ai-dish-img" onerror="this.src=\'https://via.placeholder.com/80?text=Food\'">' +
            '<div class="flex-grow-1 overflow-hidden">' +
              '<div class="d-flex justify-content-between gap-1">' +
                '<strong class="small text-truncate d-block" style="max-width:160px;">' + dish.name + '</strong>' +
                '<span class="badge bg-success bg-opacity-10 text-success" style="font-size:0.6rem;flex-shrink:0;">Live</span>' +
              '</div>' +
              '<div class="d-flex align-items-center gap-2 mt-1">' +
                '<span class="fw-bold text-danger small">Rs. ' + Number(dish.price).toLocaleString() + '</span>' +
                '<span class="badge bg-light text-muted border" style="font-size:0.6rem;">' + dish.category_name + '</span>' +
              '</div>' +
              '<p class="text-muted mb-0 mt-1 text-truncate" style="font-size:0.71rem;">' + (dish.description || '') + '</p>' +
            '</div>' +
          '</div>' +
          '<div class="ai-reason-box mt-1"><i class="bi bi-lightbulb-fill text-warning me-1"></i>' + dish.ai_reason + '</div>' +
          '<div class="d-flex gap-2 mt-2">' +
            '<button type="button" class="btn btn-sm btn-danger rounded-pill flex-grow-1 fw-bold py-1 ai-add-btn" style="font-size:0.75rem;">' +
              '<i class="bi bi-cart-plus-fill me-1"></i> Add to Cart</button>' +
            '<button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-1 ai-view-btn" style="font-size:0.75rem;">Details</button>' +
          '</div>';
        (function (d) {
          card.querySelector('.ai-add-btn').onclick  = function () { addToCart(d, true); };
          card.querySelector('.ai-view-btn').onclick = function () { openDishModal(d); };
        })(dish);
        container.appendChild(card);
      });
    }

    var m = msgs();
    if (m && container.children.length) {
      var row = document.createElement('div');
      row.className = 'ai-msg-row bot';
      row.appendChild(container);
      m.appendChild(row);
      scrollBottom();
    }

    showFollowUps();
  }

  function showFollowUps() {
    setTimeout(function () {
      appendBot(
        'Anything else I can help with? 😊',
        makeChips([
          { label: '💸 Cheaper options' },
          { label: '🔁 More options' },
          { label: '🌶️ Make it spicy' },
          { label: '🍱 Build a combo', p: true },
          { label: '🎲 Surprise me!' },
          { label: '🔄 Start over' }
        ], function (item) {
          var map = {
            '💸 Cheaper options': 'Show me cheaper options',
            '🔁 More options':    'Show me more options',
            '🌶️ Make it spicy':  'I want something spicy',
            '🍱 Build a combo':   'Build me a complete meal combo',
            '🎲 Surprise me!':    null,
            '🔄 Start over':      null
          };
          if (item.label === '🎲 Surprise me!') { appendUser(item.label); doSurprise(); }
          else if (item.label === '🔄 Start over') { appendUser(item.label); renderWelcome(); }
          else { doChat(map[item.label] || item.label); }
        })
      );
    }, 600);
  }

  // ─── CART INTEGRATION ────────────────────────────────────────
  function addToCart(dish, showDrawer) {
    var product = {
      id:    dish.cart_id || dish.id,
      name:  dish.name,
      price: parseFloat(dish.price),
      img:   dish.image_url
    };
    if (typeof window.addToCart === 'function') {
      window.addToCart(product, !showDrawer);
      return;
    }
    var cart = [];
    try { cart = JSON.parse(localStorage.getItem('foods_inn_cart') || '[]'); } catch (e) {}
    var found = null;
    for (var i = 0; i < cart.length; i++) { if (cart[i].id == product.id) { found = cart[i]; break; } }
    if (found) found.qty += 1;
    else cart.push({ id: product.id, name: product.name, price: product.price, img: product.img, qty: 1 });
    try { localStorage.setItem('foods_inn_cart', JSON.stringify(cart)); } catch (e) {}
    var badge = el('cartCountBadge');
    if (badge) badge.textContent = cart.reduce(function (s, i) { return s + i.qty; }, 0);
    if (showDrawer) openCart();
  }

  function openCart() {
    if (typeof window.updateCartUI === 'function') window.updateCartUI();
    var cartEl = el('cartOffcanvas');
    if (cartEl && typeof bootstrap !== 'undefined') {
      (bootstrap.Offcanvas.getInstance(cartEl) || new bootstrap.Offcanvas(cartEl)).show();
    }
  }

  function openDishModal(dish) {
    if (dish.source === 'dish' && typeof window.openCustomizerModal === 'function') {
      window.openCustomizerModal({ id: dish.id, name: dish.name, price: parseFloat(dish.price), img: dish.image_url, desc: dish.description || '' });
      return;
    }
    var modalEl = el('aiDishDetailModal');
    if (!modalEl || typeof bootstrap === 'undefined') return;
    el('aiDetailImg').src                   = dish.image_url;
    el('aiDetailName').textContent           = dish.name;
    el('aiDetailCat').textContent            = dish.category_name;
    el('aiDetailPrice').textContent          = 'Rs. ' + Number(dish.price).toLocaleString();
    el('aiDetailDesc').textContent           = dish.description || 'Freshly prepared at ZOVIO.';
    el('aiDetailReason').textContent         = dish.ai_reason || '';
    el('aiDetailAddBtn').onclick = function () {
      addToCart(dish, true);
      bootstrap.Modal.getInstance(modalEl) && bootstrap.Modal.getInstance(modalEl).hide();
    };
    (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
  }

  // ─── WINDOW TOGGLE ───────────────────────────────────────────
  function toggleWindow(force) {
    var win = el('zovioAiWindow');
    if (!win) return;
    isOpen = (typeof force === 'boolean') ? force : !isOpen;
    if (isOpen) {
      win.classList.add('open');
      if (!initialized) { initialized = true; renderWelcome(); }
      scrollBottom();
    } else {
      win.classList.remove('open');
    }
  }

  window.openZovioAI = function () { toggleWindow(true); };

  document.addEventListener('DOMContentLoaded', function () {
    var fab     = el('zovioAiFab');
    var closeBtn= el('zovioAiCloseBtn');
    var resetBtn= el('zovioAiResetBtn');
    var form    = el('zovioAiForm');
    var inp     = el('zovioAiInput');
    if (!fab) return;

    fab.addEventListener('click',     function () { toggleWindow(); });
    if (closeBtn) closeBtn.addEventListener('click', function () { toggleWindow(false); });
    if (resetBtn) resetBtn.addEventListener('click', function () { initialized = true; renderWelcome(); });
    if (form) form.addEventListener('submit', function (e) {
      e.preventDefault();
      var text = inp ? inp.value.trim() : '';
      if (text) doChat(text);
    });
  });
})();
