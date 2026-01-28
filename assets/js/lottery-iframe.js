/**
 * EHL Lottery Iframe Integration
 * 
 * Handles iframe loading and communication with lottery application
 */

(function () {
    'use strict';

    // Get configuration from localized script
    const config = window.ehlLotteryConfig || {};

    // Extract configuration values
    const iframeURL = config.iframeURL;
    const USER_ID = config.USER_ID;
    const KEY = config.KEY;
    const customerOrderRef = config.customerOrderRef;
    const callbackUrl = config.callbackUrl;
    const email = config.email;
    const phone = config.phone;
    const winamount = config.winamount;
    const customerNo = config.customerNo;
    const show_second_toggle = config.show_second_toggle;
    const callbackGameFinished = config.callbackGameFinished;
    const autoOpen = config.autoOpen;

    // Storage key for tracking if lottery was already shown for this specific order
    const LOTTERY_SHOWN_KEY = 'ehl_lottery_shown_order_' + customerOrderRef;

    /**
     * Initialize lottery when DOM is ready
     */
    document.addEventListener('DOMContentLoaded', function () {
        const openButton = document.getElementById('openIframe');
        const iframeWrapper = document.getElementById('reactAppIframeWrapper');
        const iframe = document.getElementById('reactAppIframe');
        const appScreen = window.innerWidth < 800;

        // Validate required elements
        if (!iframeWrapper || !openButton || !iframe) {
            console.error('EHL Lottery: Required elements not found');
            return;
        }

        // Validate configuration
        if (!iframeURL || !USER_ID || !KEY) {
            console.error('EHL Lottery: Missing required configuration');
            return;
        }

        // Check if lottery was already shown for this specific order
        const lotteryAlreadyShown = sessionStorage.getItem(LOTTERY_SHOWN_KEY);

        /**
         * Open iframe and apply styles
         */
        function openIframe() {
            // Inject styles if not already present
            if (!document.getElementById('ehl-iframe-styles')) {
                const style = document.createElement('style');
                style.id = 'ehl-iframe-styles';
                style.innerHTML = `
                    #reactAppIframeWrapper {
                        position: fixed;
                        top: 0;
                        left: 0;
                        right: 0;
                        bottom: 0;
                        visibility: hidden;
                        opacity: 0;
                        transition: visibility 0.5s, opacity 0.5s;
                        z-index: 999999;
                        background: rgba(0, 0, 0, 0.8);
                    }
                    #reactAppIframe {
                        position: absolute;
                        top: 0;
                        left: 0;
                        right: 0;
                        bottom: 0;
                        width: 100%;
                        height: 100%;
                        border: none;
                    }
                    #reactAppIframeWrapper.ehl-visible {
                        visibility: visible;
                        opacity: 1;
                    }
                `;
                document.head.appendChild(style);
            }

            // Show wrapper
            iframeWrapper.style.display = 'block';

            // Fade in with slight delay
            setTimeout(function () {
                iframeWrapper.classList.add('ehl-visible');
            }, 10);

            // Load iframe source if not already loaded
            if (!iframe.src) {
                iframe.src = iframeURL;
            }

            // Mark lottery as shown for this order
            sessionStorage.setItem(LOTTERY_SHOWN_KEY, 'true');
        }

        /**
         * Close iframe and reload page
         */
        function closeIframe() {
            iframe.src = 'about:blank';
            iframeWrapper.classList.remove('ehl-visible');

            // Hide wrapper
            setTimeout(function () {
                iframeWrapper.style.display = 'none';
            }, 500);
        }

        /**
         * Send configuration to iframe
         */
        function sendMessage() {
            iframe.contentWindow.postMessage(
                {
                    USER_ID: USER_ID,
                    KEY: KEY,
                    customerOrderRef: customerOrderRef,
                    email: email,
                    phone: phone,
                    winamount: winamount,
                    customerNo: customerNo,
                    callbackUrl: callbackUrl,
                    appScreen: appScreen,
                    show_second_toggle: show_second_toggle,
                    callbackGameFinished: callbackGameFinished,
                },
                iframeURL
            );
        }

        // Handle button click
        openButton.addEventListener('click', openIframe);

        // Handle iframe load
        iframe.addEventListener('load', function () {
            sendMessage();

            // Send again after delay for iOS compatibility
            setTimeout(sendMessage, 500);
        });

        // Listen for messages from iframe
        window.addEventListener('message', function (event) {
            // Verify origin
            if (event.origin !== iframeURL) {
                return;
            }

            const data = event.data || event.message || {};
            const action = data.action;
            const type = data.type;
            const token = data.token;

            // Handle close actions
            if (action === 'closeIframe' || action === 'closeIframeSuccess') {
                closeIframe();
                return;
            }

            // Handle redirect actions (BankID, Swish)
            if (action === 'redirect' && type && token) {
                let redirectUrl = '';

                if (type === 'bankid') {
                    redirectUrl = getBankIdUrl(token);
                } else if (type === 'swish') {
                    redirectUrl = getSwishUrl(token);
                }

                if (redirectUrl) {
                    window.location = redirectUrl;
                }
            }
        });

        // Auto-open if configured and not already shown for this order
        if (autoOpen && !lotteryAlreadyShown) {
            setTimeout(function () {
                openButton.click();
            }, 1000);
        }
    });

    /**
     * Create iOS return URL
     * 
     * @param {boolean} isChrome Is Chrome browser
     * @param {string} url Current URL
     * @return {string} Return URL
     */
    function createIOSReturnUrl(isChrome, url) {
        if (isChrome) {
            return 'googlechromes://';
        }
        return url.includes('#') ? url + 'z' : url + '#xyz123';
    }

    /**
     * Get Swish payment URL
     * 
     * @param {string} token Payment token
     * @return {string} Swish URL
     */
    function getSwishUrl(token) {
        if (!token) {
            return '';
        }

        const isIOS = /iphone|ipad/i.test(navigator.userAgent);
        const isChrome = /CriOs/i.test(navigator.userAgent);

        let callbackUrl = '';

        if (isIOS) {
            callbackUrl = encodeURIComponent(createIOSReturnUrl(isChrome, window.location.href));
        } else {
            callbackUrl = encodeURIComponent('nhjgml123df:///');
        }

        return `swish://paymentrequest?token=${token}&callbackurl=${callbackUrl}`;
    }

    /**
     * Get BankID authentication URL
     * 
     * @param {string} token Authentication token
     * @return {string} BankID URL
     */
    function getBankIdUrl(token) {
        if (!token) {
            return '';
        }

        const isIOS = /iphone|ipad/i.test(navigator.userAgent);

        if (isIOS) {
            const isChrome = /CriOs/i.test(navigator.userAgent);
            const redirect = encodeURIComponent(createIOSReturnUrl(isChrome, window.location.href));
            return `bankid:///?autostarttoken=${token}&redirect=${redirect}`;
        }

        return `bankid:///?autostarttoken=${token}&redirect=null`;
    }

})();