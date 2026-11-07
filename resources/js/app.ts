/**
 * Application-level browser behavior that is not owned by a reusable Blade
 * or Livewire component. Meal ingredient rows are managed by the MealForm
 * Livewire component.
 *
 * Registers the Alpine components behind <x-date-input> and <x-select-input>:
 * phones and tablets get the native control (the platform picker), screens
 * from Tailwind's lg breakpoint up get the BladewindUI control. Both edit one
 * value, which the Blade component exposes through x-modelable and a hidden
 * form field.
 */

/** The subset of Alpine's magic properties these components use. */
interface AlpineMagics {
    $refs: Record<string, HTMLElement>;
    $watch(property: string, callback: (value: unknown) => void): void;
}

interface AlpineGlobal {
    data(name: string, callback: (...args: string[]) => object): void;
}

/** An Alpine data object whose methods can use Alpine's magic properties. */
type AlpineComponent<State> = State & ThisType<State & AlpineMagics>;

declare global {
    interface Window {
        Alpine: AlpineGlobal;
    }
}

/** Matches Tailwind's lg breakpoint, where the tab bar becomes the top bar. */
const desktopQuery = window.matchMedia('(min-width: 64rem)');

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js');
    });
}

/**
 * Points the BladewindUI control at the visible field label, because the
 * label's for attribute targets the native control.
 *
 * @param control BladewindUI element that receives focus.
 * @param labelId Id of the field label.
 */
function labelDesktopControl(control: Element | null, labelId: string): void {
    if (labelId !== '' && document.getElementById(labelId) !== null) {
        control?.setAttribute('aria-labelledby', labelId);
    }
}

interface ResponsiveDate {
    value: string;
    init(): void;
    desktopInput(): HTMLInputElement | null;
    pickDesktopDate(event: Event): void;
    readableValue(): string;
}

/** Short Dutch date shown over the BladewindUI picker, e.g. "zo 15 nov 2026". */
const readableDate = new Intl.DateTimeFormat('nl-NL', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });

/**
 * A date as yyyy-mm-dd, edited by <input type="date"> or the BladewindUI datepicker.
 *
 * @param initialValue Date the field starts with.
 * @param labelId Id of the label describing the field.
 */
function responsiveDate(initialValue: string, labelId: string): AlpineComponent<ResponsiveDate> {
    return {
        value: initialValue,
        init(): void {
            const input = this.desktopInput();

            labelDesktopControl(input, labelId);
            input?.setAttribute('readonly', '');
            input?.setAttribute('aria-description', this.readableValue());
            this.$watch('value', (value) => {
                const input = this.desktopInput();

                if (input !== null && input.value !== value) {
                    input.value = String(value ?? '');
                }

                input?.setAttribute('aria-description', this.readableValue());
            });
        },
        desktopInput(): HTMLInputElement | null {
            return this.$refs.desktop.querySelector<HTMLInputElement>('input.bw-input');
        },
        pickDesktopDate(event: Event): void {
            if (event.target === this.desktopInput()) {
                this.value = this.desktopInput()?.value ?? '';
            }
        },
        readableValue(): string {
            const [year, month, day] = this.value.split('-').map(Number);

            return year && month && day ? readableDate.format(new Date(year, month - 1, day)) : '';
        },
    };
}

interface ResponsiveSelect {
    value: string;
    init(): void;
    desktopValue(): HTMLInputElement | null;
    pullFromDesktop(): void;
    pushToDesktop(): void;
}

/**
 * One choice from a fixed list, edited by a native <select> or the BladewindUI select.
 *
 * BladewindUI's select keeps its choice in a hidden input without firing an
 * event, so interaction is read back after its own handlers have run, and a
 * choice made natively is replayed by clicking the matching item.
 *
 * @param initialValue Option value the field starts with ('' for none).
 * @param labelId Id of the label describing the field.
 */
function responsiveSelect(initialValue: string, labelId: string): AlpineComponent<ResponsiveSelect> {
    return {
        value: initialValue,
        init(): void {
            labelDesktopControl(this.$refs.desktop.querySelector('[aria-controls]'), labelId);
            desktopQuery.addEventListener('change', () => {
                if (desktopQuery.matches) {
                    this.pushToDesktop();
                }
            });
        },
        desktopValue(): HTMLInputElement | null {
            return this.$refs.desktop.querySelector<HTMLInputElement>('input[type="hidden"]');
        },
        pullFromDesktop(): void {
            window.setTimeout(() => {
                const input = this.desktopValue();

                if (input !== null) {
                    this.value = input.value;
                }
            });
        },
        pushToDesktop(): void {
            if (this.desktopValue()?.value === this.value) {
                return;
            }

            this.$refs.desktop
                .querySelector<HTMLElement>(`.bw-select-item[data-value="${CSS.escape(this.value)}"]`)
                ?.click();
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('responsiveDate', responsiveDate);
    window.Alpine.data('responsiveSelect', responsiveSelect);
});

export {};
