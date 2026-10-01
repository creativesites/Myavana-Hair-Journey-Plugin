/**
 * Community Tab Bridge Controller (Ported exact shortcode integration)
 *
 * @package Myavana\Next
 */

window.MyavanaNext = window.MyavanaNext || {};

MyavanaNext.Community = (function() {
    'use strict';

    let guidelinesModal = null;
    let acceptBtn = null;
    let acceptCheckbox = null;

    function init() {
        guidelinesModal = document.getElementById('communityGuidelinesModal');
        if (guidelinesModal) {
            acceptBtn = document.getElementById('btnAcceptGuidelines');
            acceptCheckbox = document.getElementById('guidelinesAcceptCheckbox');

            if (acceptCheckbox && acceptBtn) {
                acceptCheckbox.addEventListener('change', function() {
                    acceptBtn.disabled = !this.checked;
                });

                acceptBtn.addEventListener('click', handleAcceptGuidelines);
            }

            // Close on backdrop if already accepted or dismissable
            document.getElementById('communityGuidelinesBackdrop')?.addEventListener('click', function() {
                if (isGuidelinesAccepted()) {
                    closeGuidelinesModal();
                }
            });
        }

        // Intercept hashchange / tab navigation to Community
        window.addEventListener('hashchange', checkCommunityTab);
        document.querySelectorAll('[data-tab="community"]').forEach(link => {
            link.addEventListener('click', () => setTimeout(checkCommunityTab, 50));
        });

        checkCommunityTab();
    }

    function isGuidelinesAccepted() {
        if (window.myavanaNextData && window.myavanaNextData.currentUser && window.myavanaNextData.currentUser.communityGuidelinesAccepted) {
            return true;
        }
        if (localStorage.getItem('myavana_community_guidelines_accepted') === '1') {
            return true;
        }
        if (guidelinesModal && guidelinesModal.getAttribute('data-accepted') === 'true') {
            return true;
        }
        return false;
    }

    function checkCommunityTab() {
        const hash = window.location.hash || '';
        const isCommunity = hash === '#community' || document.getElementById('view-community')?.classList.contains('active');
        if (!isCommunity) return;

        // If user is logged in and hasn't accepted guidelines, show modal
        const isLoggedIn = !!(window.myavanaNextData && window.myavanaNextData.currentUser && window.myavanaNextData.currentUser.id);
        if (isLoggedIn && !isGuidelinesAccepted()) {
            openGuidelinesModal();
        }
    }

    function openGuidelinesModal() {
        if (!guidelinesModal) return;
        guidelinesModal.style.display = 'grid';
        document.body.classList.add('has-active-modal');
    }

    function closeGuidelinesModal() {
        if (!guidelinesModal) return;
        guidelinesModal.style.display = 'none';
        document.body.classList.remove('has-active-modal');
    }

    async function handleAcceptGuidelines() {
        if (!acceptBtn || acceptBtn.disabled) return;
        acceptBtn.disabled = true;
        const originalText = acceptBtn.textContent;
        acceptBtn.textContent = 'Saving...';

        try {
            localStorage.setItem('myavana_community_guidelines_accepted', '1');
            if (guidelinesModal) {
                guidelinesModal.setAttribute('data-accepted', 'true');
            }

            if (window.MyavanaNext && window.MyavanaNext.API) {
                await window.MyavanaNext.API.post('profile', { communityGuidelinesAccepted: true });
            }

            closeGuidelinesModal();

            if (window.MyavanaNext && window.MyavanaNext.API && window.MyavanaNext.API.showToast) {
                window.MyavanaNext.API.showToast('Welcome to the MYAVANA Community! 🎉', 'success');
            }
        } catch (e) {
            console.error('Error saving guidelines acceptance:', e);
            closeGuidelinesModal();
        } finally {
            acceptBtn.textContent = originalText;
            acceptBtn.disabled = false;
        }
    }

    function refresh() {
        if (window.MyavanaSocialFeed && typeof window.MyavanaSocialFeed.reload === 'function') {
            window.MyavanaSocialFeed.reload();
        }
    }

    return {
        init,
        refresh,
        openGuidelinesModal,
        isGuidelinesAccepted,
    };
})();
