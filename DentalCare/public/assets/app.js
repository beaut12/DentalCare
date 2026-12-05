
const pageRoot = document.documentElement;

// Sidebar toggle (collapse on desktop, slide-in on mobile)
document.querySelectorAll('.tgl').forEach((toggleButton) => {
    toggleButton.onclick = () => {
        if (innerWidth <= 900) {
            pageRoot.classList.toggle('open');
        } else {
            pageRoot.classList.toggle('collapsed');

            try {
                localStorage.setItem(
                    'sb',
                    pageRoot.classList.contains('collapsed') ? '1' : '0'
                );
            } catch (error) {}
        }
    };
});

const sidebarOverlay = document.querySelector('.overlay');
if (sidebarOverlay) {
    sidebarOverlay.onclick = () => pageRoot.classList.remove('open');
}

// Auto-hide flash message
const flashMessage = document.querySelector('.flash');
if (flashMessage) {
    setTimeout(() => flashMessage.remove(), 4000);
}

// Tabs on patient profile
document.querySelectorAll('.tab').forEach((tabButton) => {
    tabButton.onclick = () => {
        document.querySelectorAll('.tab').forEach((otherTab) => {
            otherTab.classList.remove('on');
        });

        tabButton.classList.add('on');

        document.querySelectorAll('.pane').forEach((contentPane) => {
            contentPane.hidden = contentPane.id !== tabButton.dataset.tab;
        });
    };
});

// Editable tooth chart
const toothConditions = ['', 'Caries', 'Filled', 'Missing', 'Extract', 'Crown'];
const toothChartInput = document.getElementById('chartData');

let toothChartData = {};
try {
    toothChartData = toothChartInput && toothChartInput.value
        ? JSON.parse(toothChartInput.value)
        : {};
} catch (error) {
    toothChartData = {};
}

document.querySelectorAll('.tooth.edit').forEach((toothElement) => {
    toothElement.onclick = () => {
        const toothNumber = toothElement.dataset.t;
        const selectedCondition = toothConditions[
            (toothConditions.indexOf(toothChartData[toothNumber] || '') + 1) % toothConditions.length
        ];

        selectedCondition
            ? toothChartData[toothNumber] = selectedCondition
            : delete toothChartData[toothNumber];

        toothElement.className = 'tooth edit ' + selectedCondition.toLowerCase();
        toothElement.querySelector('i').textContent = selectedCondition
            ? selectedCondition.slice(0, 2)
            : '\u00a0';

        toothElement.title = selectedCondition;
        toothChartInput.value = JSON.stringify(toothChartData);
    };
});

// Treatment form: service checklist -> value of work -> balance
const workValueInput = document.getElementById('val');
const amountPaidInput = document.getElementById('paid');
const balanceInput = document.getElementById('bal');

if (workValueInput && amountPaidInput && balanceInput) {
    const serviceRows = [...document.querySelectorAll('.svc')];
    const otherServiceFeeInput = document.getElementById('ofee');

    const calculateTreatmentTotal = () => {
        let totalServiceFees = +(otherServiceFeeInput && otherServiceFeeInput.value) || 0;

        serviceRows.forEach((serviceRow) => {
            const serviceCheckbox = serviceRow.querySelector('.sv');
            const serviceFeeInput = serviceRow.querySelector('.fee');

            serviceFeeInput.disabled = !serviceCheckbox.checked;
            serviceRow.classList.toggle('on', serviceCheckbox.checked);

            if (serviceCheckbox.checked) {
                totalServiceFees += +serviceFeeInput.value || 0;
            }
        });

        workValueInput.value = totalServiceFees.toFixed(2);
        balanceInput.value = Math.max(
            0,
            totalServiceFees - (+amountPaidInput.value || 0)
        ).toFixed(2);
    };

    serviceRows.forEach((serviceRow) => {
        const serviceCheckbox = serviceRow.querySelector('.sv');
        const serviceFeeInput = serviceRow.querySelector('.fee');

        serviceCheckbox.onchange = () => {
            if (serviceCheckbox.checked && !(+serviceFeeInput.value)) {
                serviceFeeInput.value = (+serviceFeeInput.dataset.def || 0).toFixed(2);
            }

            calculateTreatmentTotal();
        };

        serviceFeeInput.oninput = calculateTreatmentTotal;
    });

    if (otherServiceFeeInput) {
        otherServiceFeeInput.oninput = calculateTreatmentTotal;
    }

    amountPaidInput.oninput = calculateTreatmentTotal;
    calculateTreatmentTotal();
}

// Custom confirmation modal for archiving and restoring patients
(() => {
    let activeForm = null;
    let previousFocus = null;

    const modal = document.createElement('div');
    modal.className = 'patient-confirm-overlay';
    modal.hidden = true;

    // Updated: Removed the icon above the confirmation title
    modal.innerHTML = `
        <section class="patient-confirm-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="patientConfirmTitle"
            aria-describedby="patientConfirmMessage"
            tabindex="-1">

            <h2 id="patientConfirmTitle">Archive patient?</h2>

            <p id="patientConfirmMessage">
                Are you sure you want to continue?
            </p>

            <div class="patient-confirm-patient" hidden></div>

            <div class="patient-confirm-actions">
                <button type="button" class="patient-confirm-cancel">
                    Cancel
                </button>

                <button type="button" class="patient-confirm-submit">
                    Archive Patient
                </button>
            </div>
        </section>
    `;

    document.body.appendChild(modal);

    const title = modal.querySelector('#patientConfirmTitle');
    const message = modal.querySelector('#patientConfirmMessage');
    const patient = modal.querySelector('.patient-confirm-patient');
    const cancelButton = modal.querySelector('.patient-confirm-cancel');
    const confirmButton = modal.querySelector('.patient-confirm-submit');

    const closeModal = () => {
        modal.hidden = true;
        document.body.classList.remove('patient-confirm-open');

        activeForm = null;

        if (previousFocus) {
            previousFocus.focus();
        }
    };

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form.patient-confirm-form');

        if (!form) return;

        event.preventDefault();

        activeForm = form;
        previousFocus = document.activeElement;

        const isDelete = form.dataset.action === 'delete';
        const isRestore = form.dataset.action === 'restore';
        const patientName = (form.dataset.patientName || '').trim();

        title.textContent = isDelete
            ? 'Delete record?'
            : (isRestore ? 'Restore patient?' : 'Archive patient?');

        message.textContent = isDelete
            ? (form.dataset.message || 'Delete this record? This cannot be undone.')
            : (isRestore
                ? 'This patient and their records will become available in the active patient list again.'
                : 'This patient and all of their records will be hidden from the active system. You can restore them later.');

        patient.textContent = patientName
            ? 'Patient: ' + patientName
            : '';

        patient.hidden = !patientName;

        confirmButton.textContent = isDelete
            ? 'Delete Record'
            : (isRestore ? 'Restore Patient' : 'Archive Patient');

        confirmButton.classList.toggle('is-restore', isRestore);
        modal.classList.toggle('is-restore', isRestore);

        modal.hidden = false;

        document.body.classList.add('patient-confirm-open');

        cancelButton.focus();
    });

    cancelButton.addEventListener('click', closeModal);

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    confirmButton.addEventListener('click', () => {
        if (!activeForm) return;

        const formToSubmit = activeForm;

        confirmButton.disabled = true;
        confirmButton.textContent = 'Please wait...';

        HTMLFormElement.prototype.submit.call(formToSubmit);
    });

    document.addEventListener('keydown', (event) => {
        if (modal.hidden) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            closeModal();
        }
    });
})();
