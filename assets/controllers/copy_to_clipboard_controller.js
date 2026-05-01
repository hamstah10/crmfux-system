import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['source', 'button'];
    static values  = { successDuration: { type: Number, default: 2000 } };

    copy() {
        const text = this.hasSourceTarget
            ? this.sourceTarget.value || this.sourceTarget.textContent
            : this.element.dataset.copyValue || '';

        navigator.clipboard.writeText(text.trim()).then(() => {
            this.showSuccess();
        }).catch(() => {
            const ta = document.createElement('textarea');
            ta.value = text.trim();
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            this.showSuccess();
        });
    }

    showSuccess() {
        if (this.hasButtonTarget) {
            const orig = this.buttonTarget.innerHTML;
            this.buttonTarget.innerHTML = '<i class="fa fa-check me-1"></i>Kopiert!';
            setTimeout(() => { this.buttonTarget.innerHTML = orig; }, this.successDurationValue);
        }
    }
}
