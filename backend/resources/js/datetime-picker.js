import flatpickr from "flatpickr";
import "flatpickr/dist/flatpickr.css";

// A nicer date and time picker for every <input data-datetime>.
// The form still sends "2026-12-02T14:30", the same format as before,
// but the person sees "Dec 2, 2026 · 2:30 PM" and a calendar in our colors.
export function initDateTimePickers(root = document) {
    root.querySelectorAll("input[data-datetime]").forEach((input) => {
        if (input._flatpickr) return; // already set up

        const picker = flatpickr(input, {
            enableTime: true,
            dateFormat: "Y-m-d\\TH:i", // what the server receives
            altInput: true,
            altFormat: "M j, Y · h:i K", // what the user sees
            minuteIncrement: 5,
            disableMobile: true, // same picker on phones too
            monthSelectorType: "static",
            prevArrow: "‹",
            nextArrow: "›",
            onReady: (_, __, fp) => fp.altInput.classList.add("fp-alt"),
        });

        // Expected arrival can't be before departure.
        if (input.dataset.after) {
            const start = document.getElementById(input.dataset.after);
            const sync = () => {
                const d = start?._flatpickr?.selectedDates[0];
                picker.set("minDate", d || null);
                if (
                    d &&
                    picker.selectedDates[0] &&
                    picker.selectedDates[0] < d
                ) {
                    picker.clear();
                }
            };
            start?.addEventListener("change", sync);
            sync();
        }
    });
}
