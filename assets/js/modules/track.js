/**
 * Event layer for the growth funnel (Plausible, cookieless).
 *
 * Names are fixed and props are limited to a placement or service handle, so
 * nothing personal (email, name, hair data) can be sent. A tracker that isn't
 * configured, or fails to load, says so in the console in dev.
 */
window.MyavanaNext = window.MyavanaNext || {};

MyavanaNext.Track = (function () {
    'use strict';

    var EVENTS = {
        signup_started: [],
        signup_completed: [],
        email_verified: [],
        mya_opened: [],
        mya_message_sent: [],
        hairai_cta_clicked: ['placement'],
        shop_clicked: ['placement'],
        offer_shown: ['service'],
        offer_tapped: ['service'],
        offer_dismissed: ['service'],
        quiz_started: [],
        quiz_completed: ['focus'],
        quiz_signup_clicked: []
    };
    var SAFE_VALUE = /^[a-z0-9_-]{1,48}$/;
    var warned = false;

    function config() {
        var d = window.myavanaNextData || {};
        return d.analytics || { enabled: false, debug: false };
    }

    function event(name, props) {
        if (!Object.prototype.hasOwnProperty.call(EVENTS, name)) {
            if (config().debug) console.error('[Track] unknown event "' + name + '"; not sent.');
            return false;
        }
        var clean = {};
        var allowed = EVENTS[name];
        Object.keys(props || {}).forEach(function (k) {
            var v = String(props[k]);
            if (allowed.indexOf(k) !== -1 && SAFE_VALUE.test(v)) clean[k] = v;
            else if (config().debug) console.error('[Track] dropped prop "' + k + '" on ' + name);
        });

        // Always visible to tests and other scripts, whether or not a tracker is configured.
        try {
            document.dispatchEvent(new CustomEvent('myavana:track', { detail: { name: name, props: clean } }));
        } catch (e) { /* old browser: ignore */ }

        var cfg = config();
        if (!cfg.enabled) {
            if (cfg.debug && !warned) {
                warned = true;
                console.warn('[Track] analytics is not configured (set the Plausible host and domain); events are not being recorded.');
            }
            return false;
        }
        if (typeof window.plausible !== 'function') {
            if (cfg.debug) console.error('[Track] analytics is configured but the Plausible script did not load.');
            return false;
        }
        window.plausible(name, Object.keys(clean).length ? { props: clean } : undefined);
        return true;
    }

    // Links to myavana.com carry their placement in utm_campaign (LaunchScope::myavanaUrl).
    function fromLink(a) {
        var url;
        try { url = new URL(a.href); } catch (e) { return; }
        if (!/(^|\.)myavana\.com$/i.test(url.hostname)) return;
        var placement = (url.searchParams.get('utm_campaign') || 'unspecified').toLowerCase();
        if (url.searchParams.get('utm_source') !== 'hairjourney') placement = 'untagged';
        if (url.pathname.indexOf('/pages/consumer') === 0) event('hairai_cta_clicked', { placement: placement });
        else event('shop_clicked', { placement: placement });
    }

    function init() {
        document.addEventListener('click', function (e) {
            var t = e.target && e.target.closest ? e.target : null;
            if (!t) return;
            var link = t.closest('a[href*="myavana.com"]');
            if (link) fromLink(link);
            if (t.closest('[data-open-auth="signup"], #myavana-auth-tab-signup')) event('signup_started');
            if (t.closest('[data-action="open-mya-chat"], .mya-launcher')) event('mya_opened');
            // Read the composer before the widget clears it: send button, or a starter prompt.
            var ta = document.querySelector('.mya-textarea');
            if (t.closest('.mya-primary-btn') && ta && ta.value.trim() !== '') event('mya_message_sent');
            if (t.closest('.mya-starter-btn')) event('mya_message_sent');
        }, true);

        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' || e.shiftKey || e.isComposing) return;
            if (e.target && e.target.classList && e.target.classList.contains('mya-textarea') && e.target.value.trim() !== '') {
                event('mya_message_sent');
            }
        }, true);

        // The verification link redirects back with ?myavana_email_verified=1.
        try {
            var q = new URLSearchParams(window.location.search);
            if (q.get('myavana_email_verified') === '1' && !sessionStorage.getItem('myavana_tracked_verified')) {
                sessionStorage.setItem('myavana_tracked_verified', '1');
                event('email_verified');
            }
        } catch (e) { /* storage blocked: skip the once-only guard */ }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();

    return { event: event, EVENTS: Object.keys(EVENTS) };
})();
