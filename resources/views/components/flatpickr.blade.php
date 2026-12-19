{{-- flatpickr calendar assets and initializer. Renders no markup, so include it
     once on any page that renders an `input[data-flatpickr]`.

     The input keeps `name` and submits ISO `Y-m-d H:i`; flatpickr displays
     `dd/mm/yyyy at hh:mm AM/PM` through its alt input and defaults the time
     to 12:00 AM. Bounds come from `data-flatpickr-min` and `data-flatpickr-max`
     (e.g. "today"). --}}
@once
    @push('styles')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    @endpush

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
        <script>
            (function () {
                if (typeof flatpickr !== 'function') {
                    return;
                }

                document.querySelectorAll('input[data-flatpickr]').forEach(function (input) {
                    flatpickr(input, {
                        altInput: true,
                        altFormat: 'd/m/Y \\a\\t h:i K',
                        dateFormat: 'Y-m-d H:i',
                        enableTime: true,
                        time_24hr: false,
                        defaultHour: 0,
                        defaultMinute: 0,
                        minuteIncrement: 1,
                        minDate: input.dataset.flatpickrMin || null,
                        maxDate: input.dataset.flatpickrMax || null,
                        disableMobile: true,
                    });
                });
            })();
        </script>
    @endpush
@endonce
