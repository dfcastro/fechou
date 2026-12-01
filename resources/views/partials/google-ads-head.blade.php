@php
    $googleAdsId = config('services.google_ads.id');
    $googleAdsLabel = config('services.google_ads.registration_label');
    $googleAdsRegistrationToken = null;
    $metaPixelId = config('services.meta_pixel.id');
    $metaRegistrationToken = null;

    // Dashboard can redirect first-time users to onboarding.
    // Read the token only on the first actual onboarding page render.
    if (filled($googleAdsId) && filled($googleAdsLabel)
        && request()->routeIs('onboarding') && auth()->check()) {
        $googleAdsRegistrationToken = session()->pull('google_ads_registration_pending');
    }

    // Only a successful new registration creates this one-time marker.
    if (filled($metaPixelId)
        && request()->routeIs('onboarding', 'dashboard') && auth()->check()) {
        $metaRegistrationToken = session()->pull('meta_registration_pending');
    }
@endphp

@if ((filled($googleAdsId) && filled($googleAdsLabel)) || filled($metaPixelId))
    @if ($googleAdsRegistrationToken)
        <meta name="negozia-ads-registration" content="{{ $googleAdsRegistrationToken }}">
    @endif
    @if ($metaRegistrationToken)
        <meta name="negozia-meta-registration" content="{{ $metaRegistrationToken }}">
    @endif
    <script>
        (function () {
            'use strict';

            const adsId = @json($googleAdsId);
            const registrationLabel = @json($googleAdsLabel);
            const metaPixelId = @json($metaPixelId);
            // A new opt-in is required when Meta is introduced; a previous
            // Google-only choice must not be reused as Meta consent.
            const consentKey = metaPixelId
                ? 'negozia_ads_consent_v2'
                : 'negozia_google_ads_consent_v1';
            const pendingKey = 'negozia_google_ads_registration_pending_v1';
            const metaPendingKey = 'negozia_meta_ads_registration_pending_v1';
            let trackingStarted = false;
            let metaInitialized = false;
            let lastMetaPage = null;

            function readStorage(type, key) {
                try {
                    return window[type].getItem(key);
                } catch (_) {
                    return null;
                }
            }

            function writeStorage(type, key, value) {
                try {
                    window[type].setItem(key, value);
                } catch (_) {
                    // Tracking is optional; private browsing must not break the site.
                }
            }

            function removeStorage(type, key) {
                try {
                    window[type].removeItem(key);
                } catch (_) {
                    // Tracking is optional.
                }
            }

            // Read the token from the onboarding DOM only once. Pre-queueing it
            // earlier would send two conversions when consent is already granted.
            function consumeRegistrationToken() {
                const googleTag = document.querySelector('meta[name="negozia-ads-registration"]');
                if (googleTag) {
                    const token = googleTag.getAttribute('content');
                    googleTag.remove();
                    if (token) writeStorage('sessionStorage', pendingKey, token);
                }

                const metaTag = document.querySelector('meta[name="negozia-meta-registration"]');
                if (metaTag) {
                    const token = metaTag.getAttribute('content');
                    metaTag.remove();
                    if (token) writeStorage('sessionStorage', metaPendingKey, token);
                }

                if (trackingStarted) {
                    ensureMetaPixel();
                    sendPendingRegistration();
                    sendPendingMetaRegistration();
                }
            }

            function sendPendingRegistration() {
                const token = readStorage('sessionStorage', pendingKey);
                if (!adsId || !registrationLabel || !token || typeof window.gtag !== 'function') return;
                window.gtag('event', 'conversion', {
                    send_to: adsId + '/' + registrationLabel,
                    value: 1.0,
                    currency: 'BRL',
                    transaction_id: token
                });
                removeStorage('sessionStorage', pendingKey);
            }

            function sendPendingMetaRegistration() {
                const token = readStorage('sessionStorage', metaPendingKey);
                if (!metaPixelId || !token || typeof window.fbq !== 'function') return;
                window.fbq('track', 'CompleteRegistration', {}, { eventID: token });
                removeStorage('sessionStorage', metaPendingKey);
            }

            function isMetaMarketingPage() {
                const path = window.location.pathname.replace(/\/+$/, '') || '/';
                return ['/', '/para-empresas', '/register'].includes(path);
            }

            function trackMetaPageView() {
                if (!trackingStarted || !metaPixelId || !isMetaMarketingPage()
                    || typeof window.fbq !== 'function') return;
                const page = window.location.pathname + window.location.search;
                if (page === lastMetaPage) return;
                lastMetaPage = page;
                window.fbq('track', 'PageView');
            }

            function ensureMetaPixel() {
                if (!trackingStarted || !metaPixelId) return;

                // Avoid sending page URLs from quotes, admin or account areas.
                // Only load for acquisition pages or a completed signup token.
                const conversionPending = !!readStorage('sessionStorage', metaPendingKey)
                    || !!document.querySelector('meta[name="negozia-meta-registration"]');
                if (!isMetaMarketingPage() && !conversionPending) return;

                if (!window.fbq) {
                    const fbq = function () {
                        if (fbq.callMethod) {
                            fbq.callMethod.apply(fbq, arguments);
                        } else {
                            fbq.queue.push(arguments);
                        }
                    };
                    fbq.queue = [];
                    fbq.loaded = true;
                    fbq.version = '2.0';
                    window.fbq = fbq;
                    window._fbq = fbq;

                    const script = document.createElement('script');
                    script.async = true;
                    script.src = 'https://connect.facebook.net/en_US/fbevents.js';
                    document.head.appendChild(script);
                }

                if (!metaInitialized) {
                    // Prevent automatic advanced matching/button tracking.
                    window.fbq('set', 'autoConfig', false, metaPixelId);
                    window.fbq('init', metaPixelId);
                    metaInitialized = true;
                }

                trackMetaPageView();
                sendPendingMetaRegistration();
            }

            function startTracking() {
                if (trackingStarted) return;
                trackingStarted = true;

                if (adsId && registrationLabel) {
                    // Basic consent mode: no Google request before explicit opt-in.
                    window.dataLayer = window.dataLayer || [];
                    window.gtag = window.gtag || function () {
                        window.dataLayer.push(arguments);
                    };
    
                    window.gtag('consent', 'default', {
                        ad_storage: 'denied',
                        ad_user_data: 'denied',
                        ad_personalization: 'denied',
                        analytics_storage: 'denied'
                    });
                    window.gtag('consent', 'update', {
                        ad_storage: 'granted',
                        ad_user_data: 'denied',
                        ad_personalization: 'denied',
                        analytics_storage: 'denied'
                    });
                    window.gtag('js', new Date());
                    window.gtag('config', adsId);
    
                    const script = document.createElement('script');
                    script.async = true;
                    script.src = 'https://www.googletagmanager.com/gtag/js?id='
                        + encodeURIComponent(adsId);
                    document.head.appendChild(script);
                }

                ensureMetaPixel();
                sendPendingRegistration();
                sendPendingMetaRegistration();
            }

            function showConsentBanner() {
                if (document.getElementById('negozia-ads-consent')) return;

                const banner = document.createElement('aside');
                banner.id = 'negozia-ads-consent';
                banner.setAttribute('role', 'dialog');
                banner.setAttribute('aria-label', 'Cookies de publicidade');
                banner.style.cssText = 'position:fixed;bottom:16px;left:16px;right:16px;'
                    + 'max-width:480px;z-index:10000;padding:16px;border-radius:12px;'
                    + 'background:#fff;color:#18181b;border:1px solid #d4d4d8;'
                    + 'box-shadow:0 10px 35px rgba(0,0,0,.16);font:14px/1.5 sans-serif';

                const message = document.createElement('p');
                const providers = (adsId && registrationLabel ? 'Google' : '')
                    + (metaPixelId ? (adsId && registrationLabel ? ' e Meta' : 'Meta') : '');
                message.textContent = 'Podemos usar cookies de publicidade (' + providers + ') '
                    + 'para medir visitas e cadastros provenientes dos anúncios. '
                    + 'Você pode aceitar ou recusar. O Negozia funciona normalmente sem esses cookies.';
                message.style.margin = '0 0 12px';

                const choices = document.createElement('div');
                choices.style.cssText = 'display:flex;gap:8px;flex-wrap:wrap';

                function addChoice(label, decision, background, color) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.textContent = label;
                    button.style.cssText = 'padding:8px 14px;border-radius:8px;'
                        + 'border:1px solid #a1a1aa;cursor:pointer;font-weight:600';
                    button.style.background = background;
                    button.style.color = color;
                    button.addEventListener('click', function () {
                        writeStorage('localStorage', consentKey, decision);
                        banner.remove();
                        showPreferenceButton();
                        if (decision === 'granted') {
                            if (!trackingStarted) {
                                startTracking();
                            } else if (adsId && registrationLabel && typeof window.gtag === 'function') {
                                window.gtag('consent', 'update', { ad_storage: 'granted' });
                            }
                        } else {
                            // Do not save or report a pending registration on rejection.
                            removeStorage('sessionStorage', pendingKey);
                            removeStorage('sessionStorage', metaPendingKey);
                            if (trackingStarted) {
                                if (adsId && registrationLabel && typeof window.gtag === 'function') {
                                    window.gtag('consent', 'update', { ad_storage: 'denied' });
                                }
                                // The Meta SDK cannot be unloaded safely after opt-out.
                                if (metaPixelId) window.location.reload();
                            }
                        }
                    });
                    choices.appendChild(button);
                }

                addChoice('Recusar', 'denied', '#fff', '#18181b');
                addChoice('Aceitar', 'granted', '#059669', '#fff');
                banner.append(message, choices);
                document.body.appendChild(banner);
            }

            function showPreferenceButton() {
                if (document.getElementById('negozia-ads-preferences')) return;
                const button = document.createElement('button');
                button.id = 'negozia-ads-preferences';
                button.type = 'button';
                button.textContent = 'Cookies';
                button.setAttribute('aria-label', 'Alterar consentimento de publicidade');
                button.style.cssText = 'position:fixed;bottom:12px;right:12px;'
                    + 'z-index:9999;border:1px solid #a1a1aa;border-radius:8px;'
                    + 'background:#fff;color:#27272a;font:12px sans-serif;'
                    + 'padding:6px 10px;cursor:pointer';
                button.addEventListener('click', function () {
                    button.remove();
                    showConsentBanner();
                });
                document.body.appendChild(button);
            }

            if (readStorage('localStorage', consentKey) === 'granted') {
                startTracking();
            }

            document.addEventListener('livewire:navigated', function () {
                consumeRegistrationToken();
                ensureMetaPixel();
                trackMetaPageView();
            });
            document.addEventListener('DOMContentLoaded', function () {
                consumeRegistrationToken();
                const choice = readStorage('localStorage', consentKey);
                if (choice === 'denied') {
                    removeStorage('sessionStorage', pendingKey);
                    removeStorage('sessionStorage', metaPendingKey);
                }
                if (choice === 'granted' || choice === 'denied') {
                    showPreferenceButton();
                } else {
                    showConsentBanner();
                }
            });
        })();
    </script>
@endif
