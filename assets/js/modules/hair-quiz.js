/**
 * Hair quiz page (/hair-quiz/). Answers go to the server, which scores them
 * and decides how much a guest may see. Copy comes from the server config.
 */
(function () {
    'use strict';

    var cfg = window.MYAVANA_QUIZ;
    var root = document.getElementById('quiz');
    if (!cfg || !root) return;

    var KEY = 'myavana_quiz_answers';
    var answers = {};
    var step = 0;

    function track(name, props) {
        if (window.MyavanaNext && MyavanaNext.Track) MyavanaNext.Track.event(name, props);
    }
    function el(tag, attrs, text) {
        var n = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (k) { n.setAttribute(k, attrs[k]); });
        if (text) n.textContent = text;
        return n;
    }
    function clear() { while (root.firstChild) root.removeChild(root.firstChild); }

    function saved() {
        try { return JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) { return null; }
    }
    function save() { try { localStorage.setItem(KEY, JSON.stringify(answers)); } catch (e) { /* private mode: fine */ } }

    function renderQuestion() {
        var q = cfg.questions[step];
        clear();
        var bar = el('div', { 'class': 'progress', role: 'progressbar', 'aria-valuemin': 0, 'aria-valuemax': cfg.questions.length, 'aria-valuenow': step });
        var fill = el('i'); fill.style.width = (step / cfg.questions.length * 100) + '%'; bar.appendChild(fill);
        root.appendChild(bar);
        root.appendChild(el('p', { 'class': 'note' }, 'Question ' + (step + 1) + ' of ' + cfg.questions.length));
        var h = el('h2', { tabindex: '-1' }, q.q); root.appendChild(h);
        q.options.forEach(function (text, i) {
            var b = el('button', { 'class': 'opt', type: 'button' }, text);
            b.addEventListener('click', function () {
                answers[q.id] = i;
                if (step + 1 < cfg.questions.length) { step++; renderQuestion(); } else { submit(); }
            });
            root.appendChild(b);
        });
        if (step > 0) {
            var back = el('button', { 'class': 'btn alt', type: 'button' }, 'Back');
            back.addEventListener('click', function () { step--; renderQuestion(); });
            var row = el('div', { 'class': 'row' }); row.appendChild(back); root.appendChild(row);
        }
        h.focus();
    }

    function submit() {
        clear();
        root.appendChild(el('p', {}, 'Working it out…'));
        save();
        fetch(cfg.endpoint, {
            method: 'POST', credentials: 'same-origin',
            headers: Object.assign({ 'Content-Type': 'application/json' }, cfg.nonce ? { 'X-WP-Nonce': cfg.nonce } : {}),
            body: JSON.stringify({ answers: answers })
        }).then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.message || 'Something went wrong'); return j; }); })
          .then(renderResult)
          .catch(function (e) {
              clear();
              root.appendChild(el('p', {}, "We couldn't work out your result just now. " + (e.message || '') + ' Please try again.'));
              var retry = el('button', { 'class': 'btn', type: 'button' }, 'Try again');
              retry.addEventListener('click', submit); root.appendChild(retry);
          });
    }

    function renderResult(r) {
        clear();
        track('quiz_completed', { focus: r.focus });
        root.appendChild(el('p', { 'class': 'note' }, 'Your result'));
        var h = el('h1', { tabindex: '-1' }, r.title); root.appendChild(h);
        root.appendChild(el('p', {}, r.summary));
        if (r.because && r.because.length) {
            root.appendChild(el('p', { 'class': 'because' }, 'Because you told us: ' + r.because.join('; ') + '.'));
        }
        if (r.unlocked) {
            root.appendChild(el('h2', {}, 'Where to start'));
            var ul = el('ul', { 'class': 'tips' });
            r.tips.forEach(function (t) { ul.appendChild(el('li', {}, t)); });
            root.appendChild(ul);
            root.appendChild(el('p', { 'class': 'note' }, 'This is guidance from your answers, not an analysis. For measurements from your own photos, HairAI is the next step.'));
            var row = el('div', { 'class': 'row' });
            var a = el('a', { 'class': 'btn', href: r.hairAiUrl, target: '_blank', rel: 'noopener' }, 'See HairAI');
            var home = el('a', { 'class': 'btn alt', href: cfg.signupUrl.replace(/#auth$/, '#today') }, 'Open my Hair Journey');
            row.appendChild(a); row.appendChild(home); root.appendChild(row);
            try { localStorage.removeItem(KEY); } catch (e) { /* ignore */ }
        } else {
            var lock = el('div', { 'class': 'lock' });
            lock.appendChild(el('strong', {}, 'Your full guidance is one step away'));
            lock.appendChild(el('p', {}, 'Create a free account to see the three steps for this focus area and keep them in your Hair Journey. Your answers are kept in this browser until then.'));
            var s = el('a', { 'class': 'btn', href: cfg.signupUrl }, 'Create my free account');
            s.addEventListener('click', function () { track('quiz_signup_clicked'); });
            lock.appendChild(s);
            root.appendChild(lock);
            root.appendChild(el('p', { 'class': 'note' }, 'This is guidance based on what you told us. It is not an analysis of your hair.'));
        }
        h.focus();
    }

    var start = document.getElementById('quiz-start');
    if (start) start.addEventListener('click', function () { track('quiz_started'); renderQuestion(); });

    // A member who took the quiz as a guest comes back to find their result waiting.
    var prior = saved();
    if (cfg.loggedIn && prior && Object.keys(prior).length === cfg.questions.length) { answers = prior; submit(); }
})();
