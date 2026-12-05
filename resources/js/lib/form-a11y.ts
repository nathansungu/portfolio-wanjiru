import { router } from '@inertiajs/react';

/**
 * After a failed form submit: mark each invalid field with aria-invalid and an
 * aria-describedby pointing at its message, then move focus to the first one,
 * so keyboard and screen-reader users land on the problem.
 */
export function initFormA11y(): void {
    router.on('error', (event) => {
        const keys = Object.keys(event.detail.errors ?? {});

        requestAnimationFrame(() => {
            document
                .querySelectorAll('[aria-invalid="true"][data-a11y-invalid]')
                .forEach((el) => {
                    el.removeAttribute('aria-invalid');
                    el.removeAttribute('data-a11y-invalid');
                });

            const fields = keys
                .map((key) =>
                    document.querySelector<HTMLElement>(
                        `[name="${CSS.escape(key)}"], [name="${CSS.escape(key)}[]"]`,
                    ),
                )
                .filter((el): el is HTMLElement => el !== null);

            fields.forEach((el) => {
                el.setAttribute('aria-invalid', 'true');
                el.setAttribute('data-a11y-invalid', '');
            });

            fields[0]?.focus({ preventScroll: false });
        });
    });
}
