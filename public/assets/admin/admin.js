/*
 * Staff panel behaviour, all as Alpine components (CSP build: templates only
 * reference plain property and method names, logic lives here).
 *
 * adminShell  page loads, form posts and toggles over AJAX, toasts, confirm
 *             dialog, auto refresh, sidebar (rail on desktop, drawer on
 *             phones, Ctrl+B) and the light / dark / device theme
 * quickAdd    "+ New" next to a select: create the option without leaving the page
 */
(function () {
  const token = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  const nonce = () => document.querySelector('script[nonce]')?.nonce || '';
  const AJAX = { 'X-Admin-Ajax': '1', 'X-Requested-With': 'XMLHttpRequest' };

  function el(tag, attrs, text) {
    const node = document.createElement(tag);
    Object.entries(attrs || {}).forEach(([k, v]) => node.setAttribute(k, v));
    if (text !== undefined) node.textContent = text;
    return node;
  }

  /* ---------- toasts ---------- */
  function toast(message, type, link) {
    const box = document.getElementById('admin-toasts');
    if (!box || !message) return;
    const item = el('div', { class: 'admin-toast admin-toast-' + (type || 'success'), role: type === 'error' ? 'alert' : 'status' });
    item.append(el('span', {}, message));
    if (link) {
      const a = el('a', { href: link.href }, link.label);
      item.append(a);
    }
    const close = el('button', { type: 'button', class: 'btn-close', 'aria-label': 'Close' });
    close.addEventListener('click', () => item.remove());
    item.append(close);
    box.append(item);
    setTimeout(() => item.remove(), type === 'error' ? 8000 : 4500);
  }
  window.adminToast = toast;

  /* ---------- field errors from a 422 response ---------- */
  function fieldName(key) {
    const parts = key.split('.');
    return parts[0] + parts.slice(1).map((p) => '[' + p + ']').join('');
  }

  function clearErrors(scope) {
    scope.querySelectorAll('[data-ajax-error]').forEach((n) => n.remove());
    scope.querySelectorAll('.is-invalid').forEach((n) => n.classList.remove('is-invalid'));
  }

  function showErrors(scope, errors) {
    clearErrors(scope);
    let first = null;
    let unplaced = [];
    Object.entries(errors || {}).forEach(([key, messages]) => {
      const message = Array.isArray(messages) ? messages[0] : messages;
      first = first || message;
      const name = fieldName(key);
      const field = scope.querySelector('[name="' + name + '"]') || scope.querySelector('[name="' + name + '[]"]');
      if (!field || field.type === 'hidden') {
        unplaced.push(message);
        return;
      }
      field.classList.add('is-invalid');
      const anchor = field.closest('.input-group, .form-check, .image-field') || field;
      anchor.insertAdjacentElement('afterend', el('div', { class: 'invalid-feedback d-block', 'data-ajax-error': '' }, message));
    });
    if (first) toast(unplaced[0] || first, 'error');
    const firstField = scope.querySelector('.is-invalid');
    if (firstField) firstField.focus({ preventScroll: false });
  }

  async function readJson(res) {
    try { return await res.json(); } catch (e) { return {}; }
  }

  /* ---------- the shell ---------- */
  document.addEventListener('alpine:init', () => {
    window.Alpine.data('adminShell', () => ({
      loading: false,
      confirmOpen: false,
      confirmText: '',
      pendingForm: null,
      pendingSubmitter: null,
      refreshTimer: null,

      init() {
        document.addEventListener('click', (e) => this.onClick(e));
        document.addEventListener('submit', (e) => this.onSubmit(e));
        document.addEventListener('change', (e) => this.onChange(e));
        document.addEventListener('keydown', (e) => this.onKey(e));
        window.addEventListener('popstate', () => this.load(location.href, { push: false }));
        window.addEventListener('admin:reload', () => this.reload());
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => this.applyTheme());
        this.applyTheme();
        this.afterSwap();
      },

      /* sidebar */
      isDesktop() {
        return window.matchMedia('(min-width: 992px)').matches;
      },

      toggleSidebar() {
        const root = document.documentElement;
        if (this.isDesktop()) {
          const collapsed = root.classList.toggle('sidebar-collapsed');
          try { localStorage.setItem('erp-sidebar', collapsed ? 'collapsed' : 'open'); } catch (e) {}
        } else {
          root.classList.toggle('sidebar-open');
        }
      },

      closeDrawer() {
        document.documentElement.classList.remove('sidebar-open');
      },

      onKey(e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
          e.preventDefault();
          this.toggleSidebar();
        } else if (e.key === 'Escape') {
          this.closeDrawer();
        }
      },

      /* theme: light, dark or follow the device */
      applyTheme() {
        const root = document.documentElement;
        const pref = root.dataset.themePref || 'system';
        const dark = pref === 'dark' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        document.querySelectorAll('[data-theme-set]').forEach((b) => b.classList.toggle('is-current', b.dataset.themeSet === pref));
      },

      setTheme(pref) {
        document.documentElement.dataset.themePref = pref;
        try { localStorage.setItem('erp-theme', pref); } catch (e) {}
        this.applyTheme();
        const body = new FormData();
        body.append('theme', pref);
        fetch(this.$root.dataset.themeUrl, { method: 'POST', body, headers: { ...AJAX, Accept: 'application/json', 'X-CSRF-TOKEN': token() }, credentials: 'same-origin' }).catch(() => {});
      },

      /* links */
      onClick(e) {
        const themeButton = e.target.closest('[data-theme-set]');
        if (themeButton) {
          this.setTheme(themeButton.dataset.themeSet);
          return;
        }
        if (e.target.closest('[data-print]')) {
          window.print();
          return;
        }
        if (e.target.closest('[data-sidebar-toggle]')) {
          this.toggleSidebar();
          return;
        }
        if (e.target.closest('[data-sidebar-close]')) {
          this.closeDrawer();
          return;
        }
        // In the desktop rail a group has no room to open, so widen the sidebar first.
        const summary = e.target.closest('.side-group > summary');
        if (summary && this.isDesktop() && document.documentElement.classList.contains('sidebar-collapsed')) {
          e.preventDefault();
          this.toggleSidebar();
          summary.parentElement.open = true;
          return;
        }

        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (a.target || a.hasAttribute('download') || a.hasAttribute('data-no-ajax')) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin || !url.pathname.startsWith(this.$root.dataset.base)) return;
        if (url.searchParams.has('export') || (url.hash && url.pathname === location.pathname)) return;
        e.preventDefault();
        this.navigate(url.href);
      },

      /* forms */
      onSubmit(e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-no-ajax') || form.method === 'dialog') return;
        if (form.target) return;
        e.preventDefault();
        if (form.dataset.confirm && !form.dataset.confirmed) {
          this.pendingForm = form;
          this.pendingSubmitter = e.submitter || null;
          this.confirmText = form.dataset.confirm;
          this.confirmOpen = true;
          this.$nextTick(() => document.querySelector('[data-confirm-yes]')?.focus());
          return;
        }
        this.send(form, e.submitter || null);
      },

      confirmYes() {
        const form = this.pendingForm;
        const submitter = this.pendingSubmitter;
        this.confirmNo();
        if (form) this.send(form, submitter);
      },

      confirmNo() {
        this.confirmOpen = false;
        this.pendingForm = null;
        this.pendingSubmitter = null;
      },

      async send(form, submitter) {
        if ((form.getAttribute('method') || 'get').toLowerCase() === 'get') {
          const url = new URL(form.action || location.href, location.href);
          url.search = new URLSearchParams(new FormData(form, submitter)).toString();
          this.navigate(url.href);
          return;
        }

        const buttons = form.querySelectorAll('button:not([type="button"])');
        buttons.forEach((b) => { b.disabled = true; });
        this.loading = true;
        try {
          const res = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form, submitter),
            headers: { ...AJAX, Accept: 'application/json', 'X-CSRF-TOKEN': token() },
            credentials: 'same-origin',
          });
          const data = await readJson(res);
          if (res.status === 422) {
            showErrors(form, data.errors || { form: [data.message || 'Please check the form.'] });
          } else if (res.status === 419) {
            toast('Your session expired. Reloading the page.', 'error');
            setTimeout(() => location.reload(), 1200);
          } else if (!res.ok) {
            toast(data.message || 'That did not work. Please try again.', 'error');
          } else {
            clearErrors(form);
            form.dispatchEvent(new CustomEvent('ajax:success', { detail: data }));
            if (data.redirect) {
              const target = new URL(data.redirect, location.href);
              if (!target.pathname.startsWith(this.$root.dataset.base)) {
                location.href = target.href;
                return;
              }
              const same = target.pathname === location.pathname;
              await this.load(target.href, { push: !same, keepScroll: same });
            } else {
              if (data.message) toast(data.message);
              await this.reload();
            }
          }
        } catch (err) {
          toast('No connection. Check the internet and try again.', 'error');
        } finally {
          this.loading = false;
          buttons.forEach((b) => { if (b.isConnected) b.disabled = false; });
        }
      },

      /* toggles, auto-submit selects, image previews */
      async onChange(e) {
        const input = e.target;
        if (input.matches('[data-toggle-url]')) {
          const body = new FormData();
          body.append('field', input.dataset.field);
          try {
            const res = await fetch(input.dataset.toggleUrl, {
              method: 'POST',
              headers: { ...AJAX, 'X-CSRF-TOKEN': token(), Accept: 'application/json' },
              body,
              credentials: 'same-origin',
            });
            if (!res.ok) throw new Error();
            input.checked = (await res.json()).value;
            toast('Saved.');
          } catch (err) {
            input.checked = !input.checked;
            toast('Could not save. Check your connection and try again.', 'error');
          }
          return;
        }
        if (input.matches('[data-autosubmit]') && input.form) {
          input.form.requestSubmit();
          return;
        }
        if (input.matches('input[type="file"][data-preview]')) {
          const img = document.getElementById(input.dataset.preview);
          const file = input.files && input.files[0];
          if (img && file) {
            img.src = URL.createObjectURL(file);
            img.classList.remove('d-none');
          }
        }
      },

      /* page loads */
      navigate(url) {
        return this.load(url, { push: true });
      },

      reload() {
        return this.load(location.href, { push: false, keepScroll: true, quiet: true });
      },

      async load(url, options) {
        const opts = { push: true, keepScroll: false, quiet: false, ...(options || {}) };
        if (!opts.quiet) this.loading = true;
        try {
          const res = await fetch(url, { headers: { ...AJAX, Accept: 'text/html' }, credentials: 'same-origin' });
          if ((res.headers.get('content-type') || '').includes('application/json')) {
            const data = await readJson(res);
            if (data.redirect) return this.load(data.redirect, { ...opts, push: true });
            toast(data.message || 'That page could not be opened.', 'error');
            return;
          }
          if (!res.ok && res.status !== 422) {
            toast(res.status === 403 ? 'Your role does not include that section.' : res.status === 404 ? 'That page was not found.' : 'Something went wrong. Please try again.', 'error');
            return;
          }
          const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
          const content = doc.getElementById('admin-content');
          if (!content) {
            location.href = res.url || url;
            return;
          }
          ['admin-content', 'admin-nav', 'admin-trail', 'admin-switchers'].forEach((id) => {
            const fresh = doc.getElementById(id);
            const current = document.getElementById(id);
            if (fresh && current) current.replaceWith(fresh);
          });
          document.title = doc.title;
          document.body.className = doc.body.className;
          if (opts.push) history.pushState({}, '', res.url && !res.redirected ? url : res.url);
          if (!opts.keepScroll) window.scrollTo({ top: 0 });
          this.closeDrawer();
          this.afterSwap();
        } catch (err) {
          if (!opts.quiet) toast('No connection. Check the internet and try again.', 'error');
        } finally {
          this.loading = false;
        }
      },

      afterSwap() {
        this.applyTheme();
        document.querySelectorAll('[data-flash]').forEach((n) => {
          toast(n.textContent.trim(), n.dataset.flash);
          n.remove();
        });
        clearInterval(this.refreshTimer);
        const seconds = parseInt(document.getElementById('admin-content')?.dataset.refresh || '0', 10);
        if (seconds > 0) {
          this.refreshTimer = setInterval(() => {
            if (document.hidden || this.loading || this.confirmOpen) return;
            const active = document.activeElement;
            if (active && active.closest('#admin-content') && active.matches('input, textarea, select')) return;
            if (document.querySelector('.quick-modal.is-open')) return;
            this.reload();
          }, seconds * 1000);
        }
      },
    }));

    /* ---------- "+ New" next to a select ---------- */
    window.Alpine.data('quickAdd', () => ({
      isOpen: false,
      saving: false,

      open() {
        this.isOpen = true;
        this.$nextTick(() => this.$root.querySelector('[data-quick]:not([type="hidden"])')?.focus());
      },

      close() {
        this.isOpen = false;
      },

      async save() {
        if (this.saving) return;
        const root = this.$root;
        const body = new FormData();
        body.append('_token', token());
        body.append('_quick', '1');
        root.querySelectorAll('[data-quick]').forEach((input) => {
          if ((input.type === 'checkbox' || input.type === 'radio') && !input.checked) return;
          body.append(input.dataset.quick, input.value);
        });
        root.querySelectorAll('[data-quick-error]').forEach((n) => { n.textContent = ''; });
        root.querySelectorAll('[data-quick].is-invalid').forEach((n) => n.classList.remove('is-invalid'));

        this.saving = true;
        try {
          const res = await fetch(root.dataset.url, {
            method: 'POST',
            body,
            headers: { ...AJAX, Accept: 'application/json', 'X-CSRF-TOKEN': token() },
            credentials: 'same-origin',
          });
          const data = await readJson(res);
          if (res.status === 422) {
            Object.entries(data.errors || {}).forEach(([key, messages]) => {
              const base = key.split('.')[0];
              const box = root.querySelector('[data-quick-error="' + base + '"]');
              root.querySelectorAll('[data-quick="' + base + '"], [data-quick="' + base + '[]"]').forEach((n) => n.classList.add('is-invalid'));
              if (box) box.textContent = messages[0];
              else toast(messages[0], 'error');
            });
            return;
          }
          if (!res.ok) {
            toast(data.message || 'Could not add it. Please try again.', 'error');
            return;
          }
          const select = document.getElementById(root.dataset.target);
          if (select) {
            const option = new Option(data.label, data.id, true, true);
            select.append(option);
            select.value = String(data.id);
            select.dispatchEvent(new Event('change', { bubbles: true }));
          }
          root.querySelectorAll('[data-quick]').forEach((input) => {
            if (input.type === 'hidden') return;
            if (input.type === 'checkbox') input.checked = input.defaultChecked;
            else input.value = input.defaultValue;
          });
          toast(data.label + ' added.');
          this.close();
        } catch (err) {
          toast('No connection. Check the internet and try again.', 'error');
        } finally {
          this.saving = false;
        }
      },
    }));

  });

})();
