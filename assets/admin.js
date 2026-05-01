import './stimulus_bootstrap.js';
import './styles/admin.css';

// ── PlatformInvoice: auto-fill prices when a subscription is selected ─────────
document.addEventListener('DOMContentLoaded', () => {
    const subscriptionSelect = document.getElementById('PlatformInvoice_subscription');
    if (!subscriptionSelect) return;

    const field = name => document.getElementById('PlatformInvoice_' + name);

    subscriptionSelect.addEventListener('change', async () => {
        const id = subscriptionSelect.value;
        if (!id) return;

        try {
            const res  = await fetch(`/superadmin/api/subscription/${id}/pricing`);
            const data = await res.json();
            if (!res.ok) return;

            const net = field('netAmount');
            const tax = field('taxRate');
            const cur = field('currency');

            if (net) net.value = data.priceNet;
            if (tax) tax.value = data.taxRate;
            if (cur) cur.value = data.currency;
        } catch (e) {
            console.error('Subscription pricing fetch failed', e);
        }
    });
});
