const appointmentForm = document.querySelector('#appointmentform');
if (appointmentForm) {
    const dateInput = appointmentForm.elements.appointment_date;
    const timeSelect = appointmentForm.elements.time;
    const submit = appointmentForm.querySelector('[type="submit"]');
    const statusText = document.querySelector('#time-choice-status');
    const patientSelect = appointmentForm.elements.patient_id;
    const visitorInput = appointmentForm.elements.visitor_name;
    const visitorField = document.querySelector('#visitor-name-field');
    let activeRequest;

    const updateNameField = () => {
        const entersName = patientSelect.value === '';
        visitorField.hidden = !entersName;
        visitorInput.disabled = !entersName;
        visitorInput.required = entersName;
    };

    patientSelect.addEventListener('change', updateNameField);
    updateNameField();

    dateInput.addEventListener('change', async () => {
        activeRequest?.abort();
        const request = new AbortController();
        activeRequest = request;
        const previousTime = timeSelect.value;
        timeSelect.replaceChildren(new Option('Loading available times…', ''));
        timeSelect.disabled = true;
        submit.disabled = true;
        statusText.textContent = 'Loading available times.';

        try {
            if (!dateInput.value) {
                timeSelect.replaceChildren(new Option('Choose a date first', ''));
                statusText.textContent = '';
                return;
            }

            const query = new URLSearchParams({date: dateInput.value});
            if (appointmentForm.dataset.appointmentId) {
                query.set('appointment_id', appointmentForm.dataset.appointmentId);
            }
            const response = await fetch('appointment_times.php?' + query, {signal: request.signal});
            if (!response.ok) throw new Error('Appointment times unavailable');
            const options = Object.entries(await response.json());
            if (request !== activeRequest) return;

            timeSelect.replaceChildren(new Option(options.length ? 'Choose a time' : 'No available times', ''));
            for (const [value, label] of options) {
                timeSelect.add(new Option(label, value));
            }
            if (options.some(([value]) => value === previousTime)) timeSelect.value = previousTime;
            statusText.textContent = options.length
                ? 'Times are shown in the clinic’s local time.'
                : 'Choose another date to see available times.';
        } catch (error) {
            if (request !== activeRequest || error.name === 'AbortError') return;
            timeSelect.replaceChildren(new Option('Unable to load times', ''));
            statusText.textContent = 'Choose another date or reload the page to retry.';
        } finally {
            if (request === activeRequest) {
                timeSelect.disabled = false;
                submit.disabled = false;
            }
        }
    });
}
