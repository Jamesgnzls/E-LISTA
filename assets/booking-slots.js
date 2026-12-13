function renderClinicSlots(container, dentists, appointments, date, dentistId, selected, buttonClass, ignoredId = 0) {
    container.replaceChildren();
    if (!date) return;
    const day = new Date(date + 'T12:00:00').toLocaleDateString('en-US', {weekday: 'long'});
    const eligible = dentists.filter(dentist => (!dentistId || Number(dentist.dentist_id) === dentistId) && dentist.hours[day]);
    for (const hour of [8, 9, 10, 11, 13, 14, 15, 16, 17]) {
        const start = String(hour).padStart(2, '0') + ':00';
        const end = String(hour + 1).padStart(2, '0') + ':00';
        const candidates = eligible.filter(dentist => dentist.hours[day].some(window => window.start <= start && window.end >= end));
        if (!candidates.length) continue;
        const past = new Date(date + 'T' + start + ':00+08:00') <= new Date();
        const available = candidates.some(dentist => !appointments.some(appointment => {
            if (Number(appointment.id) === ignoredId && ignoredId !== 0) return false;
            const [bookedDate, bookedTime] = appointment.datetime.split(' ');
            const [bookedHour, bookedMinute] = bookedTime.split(':').map(Number);
            const bookedStart = bookedHour * 60 + bookedMinute;
            return bookedDate === date && Number(appointment.dentist_id) === Number(dentist.dentist_id)
                && ['pending', 'approved', 'done'].includes(appointment.status)
                && bookedStart < (hour + 1) * 60 && bookedStart + 60 > hour * 60;
        }));
        const button = document.createElement('button');
        button.type = 'button';
        button.className = buttonClass;
        button.textContent = (hour > 12 ? hour - 12 : hour) + ':00 ' + (hour < 12 ? 'AM' : 'PM');
        button.disabled = past || !available;
        if (button.disabled) {
            button.classList.add('booked');
            button.title = past ? 'Past time' : 'Already booked';
        }
        button.addEventListener('click', () => {
            container.querySelectorAll('button').forEach(item => item.classList.remove('active', 'time-active'));
            button.classList.add('active', 'time-active');
            selected(start);
        });
        container.append(button);
    }
    if (!container.children.length) {
        container.textContent = 'No dentist is available on this date.';
    }
}
