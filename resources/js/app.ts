/**
 * Application-level browser behavior that is not owned by a reusable Blade
 * component. Currently this module manages dynamic meal ingredient rows.
 */

/** Form controls whose names are reindexed before Laravel receives them. */
type NamedFormControl = HTMLInputElement | HTMLSelectElement;

/**
 * Finds required markup and reports a useful selector if Blade and TypeScript
 * drift apart.
 *
 * @param root Element containing the required descendant.
 * @param selector Selector relative to the root.
 */
function requiredElement<T extends Element>(root: ParentNode, selector: string): T {
    const element = root.querySelector<T>(selector);

    if (element === null) {
        throw new Error(`Application element is missing: ${selector}`);
    }

    return element;
}

const mealForm = document.querySelector<HTMLFormElement>('[data-meal-form]');

if (mealForm !== null) {
    const ingredientList = requiredElement<HTMLElement>(mealForm, '[data-ingredient-list]');
    const ingredientTemplate = requiredElement<HTMLTemplateElement>(mealForm, '[data-ingredient-template]');
    const addIngredient = requiredElement<HTMLButtonElement>(mealForm, '[data-add-ingredient]');
    const saveMeal = mealForm.querySelector<HTMLButtonElement>('[data-save-meal]');

    /** Returns the current ingredient rows in their visual order. */
    const rows = (): HTMLElement[] => [
        ...ingredientList.querySelectorAll<HTMLElement>('[data-ingredient-row]'),
    ];

    /**
     * Aligns every row's field names, IDs and labels with its current position.
     */
    const reindexRows = (): void => {
        rows().forEach((row, index) => {
            const fields: NamedFormControl[] = [
                ...row.querySelectorAll<NamedFormControl>(
                    'input[name], select[name]',
                ),
            ];

            fields.forEach((field) => {
                field.name = field.name.replace(
                    /ingredient_(label|quantity|unit)_.*/,
                    `ingredient_$1_${index}`,
                );

                if (field.id.startsWith('ingredient_')) {
                    field.id = field.id.replace(
                        /ingredient_(label|quantity|unit)_.*/,
                        `ingredient_$1_${index}`,
                    );
                }
            });

            row.querySelectorAll<HTMLLabelElement>('label[for]').forEach((label) => {
                label.htmlFor = label.htmlFor.replace(
                    /ingredient_(label|quantity|unit)_.*/,
                    `ingredient_$1_${index}`,
                );

                if (label.dataset.bwFocuses !== undefined) {
                    label.dataset.bwFocuses = label.htmlFor;
                }
            });
        });

        if (saveMeal !== null) {
            const isEmpty = rows().length === 0;
            saveMeal.disabled = isEmpty;
            saveMeal.classList.toggle('disabled', isEmpty);
            saveMeal.classList.toggle('cursor-pointer', !isEmpty);
        }
    };

    /**
     * Removes the clicked ingredient row, including the final remaining row.
     *
     * @param event Click delegated from the ingredient list.
     */
    const removeIngredient = (event: MouseEvent): void => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const removeButton = event.target.closest<HTMLButtonElement>('[data-remove-ingredient]');

        if (removeButton === null) {
            return;
        }

        removeButton.closest<HTMLElement>('[data-ingredient-row]')?.remove();
        reindexRows();
    };

    /** Adds and focuses a fresh ingredient row from the Blade template. */
    const addIngredientRow = (): void => {
        ingredientList.append(ingredientTemplate.content.cloneNode(true));
        reindexRows();
        rows().at(-1)?.querySelector<HTMLInputElement>('input[name^="ingredient_label_"]')?.focus();
    };

    ingredientList.addEventListener('click', removeIngredient);
    addIngredient.addEventListener('click', addIngredientRow);
    reindexRows();
}
