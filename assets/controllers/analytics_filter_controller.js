import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['from', 'to', 'preset'];

    connect() {
        this.highlightActivePreset();
    }

    selectPreset(event) {
        const preset = event.currentTarget.dataset.preset;
        const now = new Date();

        let from, to;
        switch (preset) {
            case 'today':
                from = to = this.formatDate(now); break;
            case 'yesterday':
                const y = new Date(now); y.setDate(y.getDate() - 1);
                from = to = this.formatDate(y); break;
            case 'this_week':
                const mon = new Date(now); mon.setDate(now.getDate() - now.getDay() + 1);
                from = this.formatDate(mon); to = this.formatDate(now); break;
            case 'last_7_days':
                const w = new Date(now); w.setDate(w.getDate() - 6);
                from = this.formatDate(w); to = this.formatDate(now); break;
            case 'this_month':
                from = this.formatDate(new Date(now.getFullYear(), now.getMonth(), 1));
                to = this.formatDate(now); break;
            case 'last_month':
                const lm = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                const lme = new Date(now.getFullYear(), now.getMonth(), 0);
                from = this.formatDate(lm); to = this.formatDate(lme); break;
            case 'this_year':
                from = `${now.getFullYear()}-01-01`; to = this.formatDate(now); break;
        }

        if (this.hasFromTarget) this.fromTarget.value = from;
        if (this.hasToTarget) this.toTarget.value = to;
        this.highlightActivePreset(preset);
    }

    formatDate(date) {
        return date.toISOString().slice(0, 10);
    }

    highlightActivePreset(active = null) {
        if (this.hasPresetTargets) {
            this.presetTargets.forEach(el => {
                el.classList.toggle('btn-primary', el.dataset.preset === active);
                el.classList.toggle('btn-outline-secondary', el.dataset.preset !== active);
            });
        }
    }
}
