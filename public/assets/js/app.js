(function () {
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const toastRoot = document.getElementById('toasts');

    function toast(message, type) {
        if (!toastRoot || !message) return;
        const item = document.createElement('div');
        item.className = 'toast ' + (type || '');
        item.textContent = message;
        toastRoot.appendChild(item);
        setTimeout(() => item.remove(), 4200);
    }

    if (toastRoot) {
        ['success', 'error', 'warning'].forEach((key) => {
            const value = toastRoot.dataset[key];
            if (value) toast(value, key);
        });
    }

    document.querySelectorAll('[data-menu]').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById('drawer')?.classList.toggle('is-open');
        });
    });

    document.querySelectorAll('[data-bell]').forEach((button) => {
        button.addEventListener('click', () => {
            button.parentElement?.querySelector('.bell-panel')?.classList.toggle('is-open');
        });
    });

    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = button.parentElement?.querySelector('input');
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            button.setAttribute('aria-label', input.type === 'password' ? 'Show password' : 'Hide password');
        });
    });

    document.querySelectorAll('[data-qty]').forEach((wrap) => {
        const input = wrap.querySelector('input');
        wrap.querySelectorAll('button').forEach((button) => {
            button.addEventListener('click', () => {
                const direction = Number(button.dataset.dir || 0);
                const min = Number(input.min || 1);
                const max = Number(input.max || 20);
                input.value = String(Math.min(max, Math.max(min, Number(input.value || 1) + direction)));
                input.dispatchEvent(new Event('change'));
            });
        });
    });

    const productForm = document.querySelector('[data-product-form]');
    if (productForm) {
        const base = Number(productForm.dataset.base || 0);
        const output = productForm.querySelector('[data-total]');
        const unitOut = document.querySelector('[data-unit]');
        const refresh = () => {
            let extra = 0;
            productForm.querySelectorAll('input:checked').forEach((input) => {
                extra += Number(input.dataset.price || 0);
            });
            const qty = Number(productForm.querySelector('[name="quantity"]')?.value || 1);
            const unit = base + extra;
            const money = (unit * qty).toFixed(2);
            if (output) output.textContent = productForm.dataset.symbol + money;
            if (unitOut) unitOut.textContent = productForm.dataset.symbol + unit.toFixed(2);
        };
        productForm.addEventListener('change', refresh);
        refresh();
    }

    document.querySelectorAll('form[data-ajax]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('[type="submit"]');
            if (button) button.disabled = true;
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: new FormData(form)
                });
                const data = await response.json();
                toast(data.message || 'Done.', data.ok ? 'success' : 'error');
                if (data.ok && data.count !== undefined) {
                    document.querySelectorAll('[data-cart-count]').forEach((node) => {
                        node.textContent = data.count;
                        node.hidden = Number(data.count) < 1;
                    });
                }
                if (data.ok && form.dataset.fav === '1') {
                    form.querySelector('button')?.classList.toggle('is-on');
                }
                if (data.redirect) window.location.href = data.redirect;
            } catch (error) {
                form.submit();
            } finally {
                if (button) button.disabled = false;
            }
        });
    });

    const modal = document.getElementById('confirm-modal');
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === '1' || !modal) return;
            event.preventDefault();
            modal.querySelector('p').textContent = form.dataset.confirm;
            modal.classList.add('is-open');
            const yes = modal.querySelector('[data-yes]');
            const no = modal.querySelector('[data-no]');
            const close = () => modal.classList.remove('is-open');
            no.onclick = close;
            yes.onclick = () => {
                form.dataset.confirmed = '1';
                close();
                form.submit();
            };
        });
    });

    document.querySelectorAll('[data-chart]').forEach((canvas) => {
        const points = JSON.parse(canvas.dataset.chart || '[]');
        const mode = canvas.dataset.mode || 'line';
        const ctx = canvas.getContext('2d');
        const rect = canvas.getBoundingClientRect();
        canvas.width = rect.width * 2;
        canvas.height = 220 * 2;
        ctx.scale(2, 2);
        const width = rect.width;
        const height = 220;
        ctx.clearRect(0, 0, width, height);
        const values = points.map((point) => Number(mode === 'orders' ? point.orders : point.revenue));
        const max = Math.max(...values, 1);
        const step = values.length > 1 ? (width - 30) / (values.length - 1) : width;
        ctx.strokeStyle = 'rgba(255,255,255,0.08)';
        ctx.beginPath();
        ctx.moveTo(10, 20);
        ctx.lineTo(10, height - 24);
        ctx.lineTo(width - 8, height - 24);
        ctx.stroke();
        ctx.beginPath();
        ctx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--orange').trim() || '#F28C28';
        ctx.lineWidth = 2;
        values.forEach((value, index) => {
            const x = 10 + index * step;
            const y = 20 + (1 - value / max) * (height - 50);
            if (index === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        });
        ctx.stroke();
    });

    const momo = document.getElementById('momo-fields');
    if (momo) {
        const syncMomo = () => {
            const selected = document.querySelector('input[name="payment_method"]:checked');
            momo.hidden = !selected || selected.value !== 'mobile_money';
        };
        document.querySelectorAll('input[name="payment_method"]').forEach((input) => input.addEventListener('change', syncMomo));
        syncMomo();
    }

    const bars = document.querySelector('[data-bars]');
    if (bars) {
        const rows = JSON.parse(bars.dataset.bars || '[]');
        const max = Math.max(...rows.map((row) => Number(row.revenue || row.total || 0)), 1);
        bars.innerHTML = rows.map((row) => {
            const value = Number(row.revenue || row.total || 0);
            const width = Math.round((value / max) * 100);
            return '<div style="margin:8px 0"><div class="small muted">' + row.name + ' · ' + row.label + '</div><div style="height:8px;border-radius:99px;background:#353535"><div style="height:8px;border-radius:99px;width:' + width + '%;background:linear-gradient(90deg,#FF9F32,#F28C28)"></div></div></div>';
        }).join('');
    }
})();
