import './bootstrap';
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
const setAdminNavigationOpen = (isOpen) => {
    if (!(adminShell instanceof HTMLElement) || !(adminSidebar instanceof HTMLElement) || !(adminNavToggle instanceof HTMLButtonElement)) return;

    adminShell.dataset.adminNavOpen = String(isOpen);
    adminSidebar.dataset.open = String(isOpen);
    adminNavToggle.setAttribute('aria-expanded', String(isOpen));
    adminNavToggle.setAttribute('aria-label', isOpen ? 'Close admin navigation' : 'Open admin navigation');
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
