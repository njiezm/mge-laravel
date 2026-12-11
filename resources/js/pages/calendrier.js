// Calendrier des dossiers (FullCalendar, licence MIT)
import { Calendar } from '@fullcalendar/core';
import frLocale from '@fullcalendar/core/locales/fr';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';

const el = document.getElementById('calendrier');
if (el) {
    const filtreUser = document.getElementById('cal-user');
    const filtresStatut = document.querySelectorAll('[name="cal-statut"]');
    const etroit = window.matchMedia('(max-width: 767.98px)').matches;

    const calendrier = new Calendar(el, {
        plugins: [dayGridPlugin, timeGridPlugin, listPlugin],
        locale: frLocale,
        initialView: etroit ? 'listMonth' : 'dayGridMonth',
        height: 'auto',
        firstDay: 1,
        weekends: true,
        dayMaxEvents: 4,
        headerToolbar: { left: 'prev,next today', center: 'title', right: etroit ? 'listMonth,dayGridMonth' : 'dayGridMonth,timeGridWeek,listMonth' },
        events: (info, succes, echec) => {
            const params = new URLSearchParams({ start: info.startStr.slice(0, 10), end: info.endStr.slice(0, 10) });
            if (filtreUser) params.set('user', filtreUser.value);
            const statuts = [...filtresStatut].filter((c) => c.checked).map((c) => c.value);
            if (statuts.length && statuts.length < filtresStatut.length) params.set('statuts', statuts.join(','));
            window.mgp.requete(`${el.dataset.url}?${params}`).then(succes).catch((e) => { window.mgp.notifier(e.message, 'erreur'); echec(e); });
        },
        eventDidMount: (info) => {
            if (info.event.extendedProps.statut) info.el.title = `${info.event.title} — ${info.event.extendedProps.statut}`;
        },
    });
    calendrier.render();
    filtreUser?.addEventListener('change', () => calendrier.refetchEvents());
    filtresStatut.forEach((c) => c.addEventListener('change', () => calendrier.refetchEvents()));
}
