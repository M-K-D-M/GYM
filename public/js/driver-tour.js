(() => {
    const launchButton = document.querySelector('[data-start-forja-tour]');
    if (!launchButton) return;

    launchButton.addEventListener('click', () => {
        const createDriver = window.driver?.js?.driver;
        if (typeof createDriver !== 'function') {
            window.alert('No se pudo cargar la guía. Revisa tu conexión a internet e inténtalo de nuevo.');
            return;
        }

        const tour = createDriver({
            showProgress: true,
            progressText: '{{current}} de {{total}}',
            nextBtnText: 'Siguiente',
            prevBtnText: 'Anterior',
            doneBtnText: 'Terminar',
            closeBtnText: 'Cerrar',
            overlayColor: '#080b09',
            overlayOpacity: 0.76,
            stagePadding: 8,
            stageRadius: 10,
            smoothScroll: true,
            popoverClass: 'forja-tour-popover',
            steps: [
                {
                    element: '[data-tour="navigation"]',
                    popover: {
                        title: 'Menú de Forja',
                        description: 'Desde aquí administras miembros, empleados, membresías, rutinas, citas y asistencias.',
                        side: 'right',
                        align: 'start',
                    },
                },
                {
                    element: '[data-tour="summary"]',
                    popover: {
                        title: 'Resumen del gimnasio',
                        description: 'Estos indicadores muestran miembros, membresías vigentes, vencimientos próximos y asistencias de hoy.',
                        side: 'bottom',
                        align: 'start',
                    },
                },
                {
                    element: '.topbar-notifications',
                    popover: {
                        title: 'Centro de notificaciones',
                        description: 'Aquí queda el historial de pagos pendientes y membresías próximas a vencer.',
                        side: 'bottom',
                        align: 'end',
                    },
                },
                {
                    element: '[data-push-registration-url] a[href*="/citas/crear"]',
                    popover: {
                        title: 'Registrar una cita',
                        description: 'Al guardar una cita, Forja registra el pago pendiente y envía el aviso a los dispositivos activados.',
                        side: 'bottom',
                        align: 'end',
                    },
                },
                {
                    element: '[data-tour="today-appointments"]',
                    popover: {
                        title: 'Citas de hoy',
                        description: 'Consulta aquí las citas que corresponden al día actual.',
                        side: 'left',
                        align: 'start',
                    },
                },
                {
                    element: '[data-enable-push]',
                    popover: {
                        title: 'Activar notificaciones',
                        description: 'Registra este navegador para recibir avisos push. El permiso se concede desde el navegador.',
                        side: 'bottom',
                        align: 'end',
                    },
                },
            ],
        });

        tour.drive();
    });
})();
