import './bootstrap';
import './candidate-profile';
import './career-passport';
import $ from 'jquery';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

const publicHeader = document.querySelector('.public-header');
const publicHeaderMenu = document.querySelector('[data-public-header-menu]');
const publicNavToggle = document.querySelector('[data-public-nav-toggle]');
const publicNavDropdowns = Array.from(document.querySelectorAll('.public-nav-dropdown'));
const publicHoverMedia = window.matchMedia('(hover: hover) and (pointer: fine)');
const menuAnimationDuration = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 170;
const setPublicNavDropdownOpen = (dropdown, isOpen, animate = true) => {
    const menu = $(dropdown).children('.public-nav-menu');

    if (isOpen) {
        closeOtherPublicNavDropdowns(dropdown);
        if (dropdown.open && dropdown.dataset.closing !== 'true') return;

        delete dropdown.dataset.closing;
        dropdown.open = true;
        if (animate) {
            menu.stop(true, true).hide().slideDown(menuAnimationDuration, () => menu.css('display', 'grid'));
        } else {
            menu.stop(true, true).css('display', 'grid');
        }
        return;
    }

    if (!dropdown.open && dropdown.dataset.closing !== 'true') return;
    if (!animate) {
        dropdown.open = false;
        delete dropdown.dataset.closing;
        menu.stop(true, true).css('display', '');
        return;
    }

    dropdown.dataset.closing = 'true';
    dropdown.open = false;
    menu.stop(true, true).css('display', 'grid').slideUp(menuAnimationDuration, () => {
        delete dropdown.dataset.closing;
        menu.css('display', '');
    });
};

const closeOtherPublicNavDropdowns = (current) => {
    publicNavDropdowns.forEach((dropdown) => {
        if (dropdown !== current) setPublicNavDropdownOpen(dropdown, false);
    });
};

const setPublicHeaderMenuOpen = (isOpen) => {
    if (!(publicHeaderMenu instanceof HTMLElement) || !(publicNavToggle instanceof HTMLButtonElement)) return;

    const menu = $(publicHeaderMenu);
    publicNavToggle.setAttribute('aria-expanded', String(isOpen));
    publicNavToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
    if (isOpen) {
        publicHeaderMenu.dataset.open = 'true';
        menu.stop(true, true).hide().slideDown(menuAnimationDuration, () => menu.css('display', 'grid'));
    } else {
        publicNavDropdowns.forEach((dropdown) => setPublicNavDropdownOpen(dropdown, false, false));
        menu.stop(true, true).slideUp(menuAnimationDuration, () => {
            publicHeaderMenu.dataset.open = 'false';
            menu.css('display', '');
        });
    }
};

if (publicHeaderMenu instanceof HTMLElement && publicNavToggle instanceof HTMLButtonElement) {
    publicNavToggle.addEventListener('click', () => {
        setPublicHeaderMenuOpen(publicNavToggle.getAttribute('aria-expanded') !== 'true');
    });
    publicHeaderMenu.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('a')) setPublicHeaderMenuOpen(false);
    });
    document.addEventListener('click', (event) => {
        if (
            publicNavToggle.getAttribute('aria-expanded') === 'true'
            && publicHeader instanceof HTMLElement
            && event.target instanceof Node
            && !publicHeader.contains(event.target)
        ) {
            setPublicHeaderMenuOpen(false);
        }
    });
}

publicNavDropdowns.forEach((dropdown) => {
    const summary = dropdown.querySelector('summary');
    summary?.addEventListener('click', (event) => {
        event.preventDefault();
        setPublicNavDropdownOpen(dropdown, publicHoverMedia.matches || !dropdown.open);
    });
    dropdown.addEventListener('pointerenter', () => {
        if (publicHoverMedia.matches) setPublicNavDropdownOpen(dropdown, true);
    });
    dropdown.addEventListener('pointerleave', () => {
        if (publicHoverMedia.matches && !dropdown.contains(document.activeElement)) {
            setPublicNavDropdownOpen(dropdown, false);
        }
    });
    dropdown.addEventListener('focusin', () => {
        if (dropdown.dataset.suppressFocusOpen === 'true') {
            delete dropdown.dataset.suppressFocusOpen;
            return;
        }
        setPublicNavDropdownOpen(dropdown, true);
    });
    dropdown.addEventListener('focusout', (event) => {
        if (!dropdown.contains(event.relatedTarget)) setPublicNavDropdownOpen(dropdown, false);
    });
});

const adminShell = document.querySelector('.admin-shell');
const adminSidebar = document.querySelector('[data-admin-sidebar]');
const adminNavToggle = document.querySelector('[data-admin-nav-toggle]');
const adminNavIcon = adminNavToggle?.querySelector('[data-admin-nav-icon]');
const setAdminNavigationOpen = (isOpen) => {
    if (!(adminShell instanceof HTMLElement) || !(adminSidebar instanceof HTMLElement) || !(adminNavToggle instanceof HTMLButtonElement)) return;

    adminShell.dataset.adminNavOpen = String(isOpen);
    adminSidebar.dataset.open = String(isOpen);
    adminNavToggle.setAttribute('aria-expanded', String(isOpen));
    adminNavToggle.setAttribute('aria-label', isOpen ? 'Close admin navigation' : 'Open admin navigation');
    if (adminNavIcon instanceof HTMLElement) adminNavIcon.textContent = isOpen ? '×' : '☰';
};

if (adminShell instanceof HTMLElement && adminSidebar instanceof HTMLElement && adminNavToggle instanceof HTMLButtonElement) {
    adminShell.dataset.adminNavReady = 'true';
    setAdminNavigationOpen(false);
    adminNavToggle.addEventListener('click', () => {
        setAdminNavigationOpen(adminNavToggle.getAttribute('aria-expanded') !== 'true');
    });
    adminSidebar.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('a')) setAdminNavigationOpen(false);
    });
    document.addEventListener('click', (event) => {
        if (
            adminShell.dataset.adminNavOpen === 'true'
            && event.target instanceof Node
            && !adminSidebar.contains(event.target)
            && !adminNavToggle.contains(event.target)
        ) {
            setAdminNavigationOpen(false);
        }
    });
    window.matchMedia('(min-width: 761px)').addEventListener('change', (event) => {
        if (event.matches) setAdminNavigationOpen(false);
    });
}

const adminNavGroups = Array.from(document.querySelectorAll('[data-admin-nav-group]'));
const setAdminNavGroupOpen = (group, isOpen) => {
    const submenu = $(group).children('.admin-nav-submenu');

    if (isOpen) {
        adminNavGroups.forEach((otherGroup) => {
            if (otherGroup !== group && otherGroup.open) setAdminNavGroupOpen(otherGroup, false);
        });
        group.open = true;
        submenu.stop(true, true).hide().slideDown(menuAnimationDuration, () => submenu.css('display', 'grid'));
    } else {
        submenu.stop(true, true).slideUp(menuAnimationDuration, () => {
            group.open = false;
            submenu.css('display', '');
        });
    }
};

adminNavGroups.forEach((group) => {
    const submenu = $(group).children('.admin-nav-submenu');
    if (!group.open) submenu.hide();
    $(group).children('summary').on('click', (event) => {
        event.preventDefault();
        setAdminNavGroupOpen(group, !group.open);
    });
});

const notificationsMenu = document.querySelector('[data-notifications-menu]');
if (notificationsMenu instanceof HTMLDetailsElement) {
    const notificationsPanel = notificationsMenu.querySelector('[data-notifications-panel]');
    const notificationCount = notificationsMenu.querySelector('[data-notification-count]');
    const notificationsSummary = notificationsMenu.querySelector('summary');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    if (
        notificationsPanel instanceof HTMLElement
        && notificationCount instanceof HTMLElement
        && notificationsSummary instanceof HTMLElement
    ) {
        let isLoadingNotifications = false;

        const updateNotificationCount = (count) => {
            if (!Number.isInteger(count) || count < 0) {
                throw new TypeError('The notification count response is invalid.');
            }

            notificationCount.textContent = count > 99 ? '99+' : String(count);
            notificationCount.hidden = count === 0;
            notificationsSummary.setAttribute(
                'aria-label',
                count === 0 ? 'Notifications' : `Notifications, ${count} unread`,
            );
        };

        const createNotificationStatus = (message) => {
            const status = document.createElement('p');
            status.textContent = message;
            return status;
        };

        const renderNotifications = (data) => {
            if (!Array.isArray(data.notifications)) {
                throw new TypeError('The notifications response is invalid.');
            }

            updateNotificationCount(data.unread_count);
            if (data.notifications.length === 0) {
                notificationsPanel.replaceChildren(createNotificationStatus('No notifications yet.'));
                return;
            }

            const list = document.createElement('div');
            list.className = 'header-notification-list';

            data.notifications.forEach((notification) => {
                if (!notification.id || !notification.title || !notification.message || !notification.url) {
                    throw new TypeError('A notification is missing required data.');
                }

                const link = document.createElement('a');
                link.className = 'header-notification-item';
                link.href = notification.url;
                link.dataset.notificationId = notification.id;
                link.dataset.read = notification.read_at ? 'true' : 'false';
                if (!notification.read_at) link.classList.add('is-unread');

                const title = document.createElement('span');
                title.className = 'header-notification-title';
                title.textContent = notification.title;

                const message = document.createElement('span');
                message.className = 'header-notification-message';
                message.textContent = notification.message;

                const time = document.createElement('span');
                time.className = 'header-notification-time';
                time.textContent = notification.created_at;

                link.append(title, message, time);
                list.append(link);
            });

            notificationsPanel.replaceChildren(list);
        };

        const loadNotifications = async () => {
            if (isLoadingNotifications) return;
            isLoadingNotifications = true;
            notificationsPanel.replaceChildren(createNotificationStatus('Loading notifications...'));

            try {
                const response = await fetch(notificationsMenu.dataset.notificationsUrl, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!response.ok) throw new Error(`Notification request failed with status ${response.status}.`);
                renderNotifications(await response.json());
            } catch (error) {
                console.error('Unable to load notifications.', error);
                notificationsPanel.replaceChildren(createNotificationStatus('Could not load notifications. Please try again.'));
            } finally {
                isLoadingNotifications = false;
            }
        };

        const markNotificationAsRead = async (id) => {
            if (!csrfToken) throw new Error('The CSRF token is unavailable.');

            const readUrl = notificationsMenu.dataset.notificationReadUrlTemplate
                .replace('__notification__', encodeURIComponent(id));
            const response = await fetch(readUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error(`Mark-as-read request failed with status ${response.status}.`);

            const data = await response.json();
            updateNotificationCount(data.unread_count);
        };

        notificationsMenu.addEventListener('toggle', () => {
            notificationsSummary.setAttribute('aria-expanded', String(notificationsMenu.open));
            if (notificationsMenu.open) loadNotifications();
        });
        notificationsPanel.addEventListener('click', async (event) => {
            if (!(event.target instanceof Element)) return;

            const link = event.target.closest('a[data-notification-id]');
            if (!(link instanceof HTMLAnchorElement) || link.dataset.read === 'true') return;

            event.preventDefault();
            try {
                await markNotificationAsRead(link.dataset.notificationId);
                link.dataset.read = 'true';
                link.classList.remove('is-unread');
                window.location.assign(link.href);
            } catch (error) {
                console.error('Unable to mark the notification as read.', error);
                notificationsPanel.prepend(createNotificationStatus('Could not mark this notification as read. Please try again.'));
            }
        });
        document.addEventListener('click', (event) => {
            if (
                notificationsMenu.open
                && event.target instanceof Node
                && !notificationsMenu.contains(event.target)
            ) {
                notificationsMenu.open = false;
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && notificationsMenu.open) {
                notificationsMenu.open = false;
                notificationsSummary.focus();
            }
        });

        loadNotifications();
    }
}

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;

    const activePublicDropdown = publicNavDropdowns.find((dropdown) => dropdown.open);
    if (activePublicDropdown) {
        setPublicNavDropdownOpen(activePublicDropdown, false);
        activePublicDropdown.dataset.suppressFocusOpen = 'true';
        activePublicDropdown.querySelector('summary')?.focus();
    }

    const activeAdminGroup = adminNavGroups.find((group) => group.open);
    if (activeAdminGroup) {
        setAdminNavGroupOpen(activeAdminGroup, false);
        activeAdminGroup.querySelector('summary')?.focus();
    }

    if (publicNavToggle?.getAttribute('aria-expanded') === 'true') {
        setPublicHeaderMenuOpen(false);
        publicNavToggle.focus();
    }
    if (adminNavToggle?.getAttribute('aria-expanded') === 'true') {
        setAdminNavigationOpen(false);
        adminNavToggle.focus();
    }
});

const jobFilterMedia = window.matchMedia('(max-width: 680px)');
const jobFilters = Array.from(document.querySelectorAll('[data-jobs-filter]'));
const updateJobFilterState = () => {
    jobFilters.forEach((filter) => {
        if (filter instanceof HTMLDetailsElement) filter.open = !jobFilterMedia.matches;
    });
};
updateJobFilterState();
jobFilterMedia.addEventListener('change', updateJobFilterState);

const homeBrowseTabs = document.querySelector('[data-home-browse-tabs]');
if (homeBrowseTabs instanceof HTMLElement) {
    const tabs = Array.from(homeBrowseTabs.querySelectorAll('[data-home-browse-tab]'));
    const panels = Array.from(document.querySelectorAll('[data-home-browse-panel]'));
    const transitionDuration = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 180;
    let activePanel = panels.find((panel) => !panel.hidden) ?? null;

    const updateHomeBrowseTab = (tab, { updateHistory = false, focus = false } = {}) => {
        const value = tab.dataset.homeBrowseTab;
        const targetPanel = panels.find((panel) => panel.dataset.homeBrowsePanel === value);
        if (!value || !targetPanel) return;
        const alreadyActive = activePanel === targetPanel && !targetPanel.hidden;

        tabs.forEach((candidate) => {
            const isSelected = candidate === tab;
            candidate.setAttribute('aria-selected', String(isSelected));
            candidate.tabIndex = isSelected ? 0 : -1;
        });

        activePanel = targetPanel;
        panels.forEach((panel) => {
            const isSelected = panel === targetPanel;
            panel.inert = !isSelected;
            panel.setAttribute('aria-hidden', String(!isSelected));

            const animation = $(panel).stop(true, true);
            if (isSelected) {
                if (alreadyActive) return;
                animation.hide();
                panel.hidden = false;
                if (transitionDuration === 0) {
                    animation.show();
                } else {
                    animation.fadeIn(transitionDuration);
                }
            } else if (!panel.hidden) {
                animation.fadeOut(transitionDuration, () => {
                    if (panel !== activePanel) panel.hidden = true;
                });
            }
        });

        if (updateHistory && !alreadyActive) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', value);
            window.history.pushState({ homeBrowseTab: value }, '', url);
        }
        if (focus) tab.focus();
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => updateHomeBrowseTab(tab, { updateHistory: true }));
        tab.addEventListener('keydown', (event) => {
            let nextIndex = index;
            if (event.key === 'ArrowRight') nextIndex = (index + 1) % tabs.length;
            else if (event.key === 'ArrowLeft') nextIndex = (index - 1 + tabs.length) % tabs.length;
            else if (event.key === 'Home') nextIndex = 0;
            else if (event.key === 'End') nextIndex = tabs.length - 1;
            else return;

            event.preventDefault();
            updateHomeBrowseTab(tabs[nextIndex], { updateHistory: true, focus: true });
        });
    });

    const syncHomeBrowseTab = () => {
        const tabValue = new URLSearchParams(window.location.search).get('tab');
        const selectedTab = tabs.find((tab) => tab.dataset.homeBrowseTab === tabValue)
            ?? tabs.find((tab) => tab.getAttribute('aria-selected') === 'true');
        if (selectedTab) updateHomeBrowseTab(selectedTab);
    };

    syncHomeBrowseTab();
    window.addEventListener('popstate', syncHomeBrowseTab);
}

document.querySelectorAll('[data-home-training-carousel]').forEach((carousel) => {
    const track = carousel.querySelector('[data-home-training-track]');
    const previous = carousel.querySelector('[data-home-training-previous]');
    const next = carousel.querySelector('[data-home-training-next]');
    if (!(track instanceof HTMLElement) || !(previous instanceof HTMLButtonElement) || !(next instanceof HTMLButtonElement)) return;

    const updateControls = () => {
        const maxScroll = track.scrollWidth - track.clientWidth;
        previous.disabled = track.scrollLeft <= 1;
        next.disabled = maxScroll <= 1 || track.scrollLeft >= maxScroll - 1;
    };
    const scroll = (direction) => {
        const card = track.querySelector('.home-training-card');
        if (!(card instanceof HTMLElement)) return;

        const gap = Number.parseFloat(window.getComputedStyle(track).columnGap) || 0;
        const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
        track.scrollBy({ left: direction * (card.getBoundingClientRect().width + gap), behavior });
    };

    previous.addEventListener('click', () => scroll(-1));
    next.addEventListener('click', () => scroll(1));
    track.addEventListener('scroll', updateControls, { passive: true });
    window.addEventListener('resize', updateControls);
    updateControls();
});

document.querySelectorAll('[data-salary-filter]').forEach((form) => {
    const minimum = form.querySelector('[name="salary_min"]');
    const maximum = form.querySelector('[name="salary_max"]');
    const minimumValue = form.querySelector('[data-salary-min-value]');
    const maximumValue = form.querySelector('[data-salary-max-value]');

    if (
        !(minimum instanceof HTMLInputElement)
        || !(maximum instanceof HTMLInputElement)
        || !(minimumValue instanceof HTMLInputElement)
        || !(maximumValue instanceof HTMLInputElement)
    ) return;

    const updateNumberInputs = (changedRange) => {
        if (Number(minimum.value) > Number(maximum.value)) {
            if (changedRange === minimum) {
                maximum.value = minimum.value;
            } else {
                minimum.value = maximum.value;
            }
        }

        minimumValue.value = minimum.value;
        maximumValue.value = maximum.value;
    };

    const updateRangeFromNumber = (numberInput, rangeInput) => {
        const fallback = rangeInput === minimum ? 0 : Number(maximum.max);
        const value = numberInput.value === '' ? fallback : Number(numberInput.value);
        rangeInput.value = String(Math.max(Number(rangeInput.min), Math.min(Number(rangeInput.max), value)));
        updateNumberInputs(rangeInput);
    };

    minimum.addEventListener('input', () => updateNumberInputs(minimum));
    maximum.addEventListener('input', () => updateNumberInputs(maximum));
    minimumValue.addEventListener('change', () => updateRangeFromNumber(minimumValue, minimum));
    maximumValue.addEventListener('change', () => updateRangeFromNumber(maximumValue, maximum));
    updateNumberInputs(null);
});

const announceBlogShareStatus = (message) => {
    const status = document.querySelector('[data-blog-share-status]');
    if (status instanceof HTMLElement) status.textContent = message;
};

const copyBlogUrl = async (url) => {
    if (!navigator.clipboard?.writeText) throw new Error('Clipboard access is unavailable.');
    await navigator.clipboard.writeText(url);
};

document.querySelectorAll('[data-blog-copy-link]').forEach((button) => {
    button.addEventListener('click', async () => {
        try {
            await copyBlogUrl(button.dataset.shareUrl);
            announceBlogShareStatus('Link copied.');
        } catch (error) {
            announceBlogShareStatus(error instanceof Error ? error.message : 'Unable to copy link.');
        }
    });
});

document.querySelectorAll('[data-blog-native-share]').forEach((button) => {
    button.addEventListener('click', async () => {
        const url = button.dataset.shareUrl;
        const title = button.dataset.shareTitle;

        try {
            if (typeof navigator.share === 'function') {
                await navigator.share({ title, text: title, url });
            } else {
                await copyBlogUrl(url);
                announceBlogShareStatus('Link copied. Share it on Instagram.');
            }
        } catch (error) {
            if (error instanceof DOMException && error.name === 'AbortError') return;
            announceBlogShareStatus(error instanceof Error ? error.message : 'Unable to share this post.');
        }
    });
});

document.querySelectorAll('[data-markdown-editor]').forEach((editor) => {
    const source = editor.querySelector('[data-markdown-source]');
    if (!(source instanceof HTMLTextAreaElement)) return;

    editor.querySelectorAll('button').forEach((button) => {
        button.addEventListener('click', () => {
            const start = source.selectionStart;
            const end = source.selectionEnd;
            const selected = source.value.slice(start, end);

            if (button.hasAttribute('data-markdown-prefix')) {
                const lineStart = source.value.lastIndexOf('\n', start - 1) + 1;
                const prefix = button.dataset.markdownPrefix ?? '';
                source.setRangeText(prefix, lineStart, lineStart, 'end');
            } else if (button.hasAttribute('data-markdown-link')) {
                const text = selected || 'link text';
                source.setRangeText(`[${text}](https://)`, start, end, 'select');
                source.setSelectionRange(start + text.length + 3, start + text.length + 11);
            } else {
                const marker = button.dataset.markdownWrap ?? '';
                source.setRangeText(`${marker}${selected || 'text'}${marker}`, start, end, 'select');
            }

            source.focus();
            source.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

});

document.querySelectorAll('[data-account-registration]').forEach((form) => {
    const accountType = form.querySelector('[name="account_type"]');
    const employerFields = form.querySelector('[data-employer-fields]');

    if (!(accountType instanceof HTMLSelectElement) || !(employerFields instanceof HTMLFieldSetElement)) return;

    const updateEmployerFields = () => {
        const isEmployer = accountType.value === 'employer';
        employerFields.hidden = !isEmployer;
        employerFields.querySelectorAll('[data-required-for-employer]').forEach((field) => {
            if (field instanceof HTMLInputElement) field.required = isEmployer;
        });
    };

    accountType.addEventListener('change', updateEmployerFields);
    updateEmployerFields();
});

const toast = Swal.mixin({
    toast: true,
    position: 'bottom-end',
    showConfirmButton: false,
    timer: 4000,
    timerProgressBar: true,
    customClass: { popup: 'app-toast' },
    didOpen: (popup) => {
        popup.addEventListener('mouseenter', () => Swal.stopTimer());
        popup.addEventListener('mouseleave', () => Swal.resumeTimer());
    },
});

const showAppToasts = async () => {
    for (const notification of document.querySelectorAll('[data-app-toast]')) {
        const type = notification.dataset.toastType;
        const icon = ['success', 'error', 'warning', 'info'].includes(type ?? '') ? type : 'info';
        const title = notification.dataset.toastMessage;
        if (title) await toast.fire({ icon, title });
    }
};

showAppToasts();

document.querySelectorAll('form[data-swal-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (form.dataset.swalConfirmed === 'true') {
            delete form.dataset.swalConfirmed;
            return;
        }

        event.preventDefault();
        Swal.fire({
            title: form.dataset.swalConfirm,
            text: form.dataset.swalConfirmText ?? 'This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Delete',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            focusCancel: true,
            buttonsStyling: false,
            customClass: {
                popup: 'app-swal-confirm',
                confirmButton: 'app-swal-confirm-button',
                cancelButton: 'app-swal-cancel-button',
            },
        }).then((result) => {
            if (!result.isConfirmed) return;

            form.dataset.swalConfirmed = 'true';
            form.requestSubmit();
        });
    });
});
