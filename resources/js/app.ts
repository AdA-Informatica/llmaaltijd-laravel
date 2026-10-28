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

    /** Displays all catalog data for the selected product in a row. */
    const updateProductDetails = (row: HTMLElement): void => {
        const select = row.querySelector<HTMLSelectElement>('select[name^="ingredient_product_id_"]');
        const quantityInput = row.querySelector<HTMLInputElement>('input[name^="ingredient_quantity_"]');
        const panel = row.querySelector<HTMLElement>('[data-product-details]');
        const option = select?.selectedOptions.item(0);
        const rawInfo = option?.dataset.productInfo;

        if (panel === null || panel === undefined || rawInfo === undefined || rawInfo === '') {
            panel?.replaceChildren();
            panel?.classList.add('hidden');
            return;
        }

        const product = JSON.parse(rawInfo) as {
            name?: string;
            barcode?: string;
            categories?: string[];
            ingredients_text?: string|null;
            nova_groups?: number|null;
            nova_estimated?: boolean;
            nutrients?: Record<string, { value: number|null; unit: string; estimated: boolean }>;
            prep_score?: { total?: number|null; price_status?: string|null };
        };

        panel.replaceChildren();
        panel.className = 'mt-2 flex w-full basis-full min-w-0 flex-nowrap items-center gap-1.5 overflow-x-auto max-[575px]:flex-wrap rounded-2xl border border-slate-200 bg-gradient-to-r from-slate-50 to-white px-2 py-2 shadow-sm';
        panel.classList.remove('hidden');

        const novaBadge = document.createElement('span');
        novaBadge.className = 'inline-flex shrink-0 items-center gap-1 rounded-xl bg-violet-100 px-2 py-2 text-xs font-semibold text-violet-800 max-[575px]:basis-full max-[575px]:justify-between';
        const novaLabel = document.createElement('span');
        novaLabel.className = 'text-[10px] uppercase tracking-wide text-violet-600';
        novaLabel.textContent = 'NOVA';
        const novaValue = document.createElement('span');
        novaValue.className = 'rounded-lg bg-white px-2 py-1 text-sm text-violet-900 shadow-sm';
        novaValue.textContent = product.nova_groups?.toString() ?? '-';
        novaBadge.append(novaLabel, novaValue);
        if (product.nova_estimated) {
            const estimate = document.createElement('span');
            estimate.className = 'rounded-lg bg-amber-100 px-2 py-1 text-[10px] text-amber-800';
            estimate.textContent = mealForm.dataset.estimatedLabel ?? 'Geschat';
            novaBadge.append(estimate);
        }
        panel.append(novaBadge);

        const nutrients = product.nutrients ?? {};
        const amount = quantityInput?.value.trim() ?? '';
        const quantity = amount === '' ? null : Number(amount);

        for (const [name, nutrient] of Object.entries(nutrients)) {
            const tile = document.createElement('div');
            tile.className = 'min-w-0 flex-1 rounded-xl border border-slate-100 max-[575px]:basis-[30%] max-[575px]:flex-none bg-white px-1.5 py-2 text-center';

            const nutrientName = document.createElement('p');
            nutrientName.className = 'truncate text-[10px] font-medium capitalize text-slate-500';
            nutrientName.textContent = name;

            const nutrientValue = document.createElement('p');
            nutrientValue.className = 'mt-1 whitespace-nowrap text-xs font-semibold text-slate-900';
            const calculatedValue = nutrient.value !== null && quantity !== null && Number.isFinite(quantity)
                ? (nutrient.value / 100) * quantity
                : null;
            nutrientValue.textContent = calculatedValue === null
                ? '-'
                : `${calculatedValue.toLocaleString('nl-NL', { maximumFractionDigits: 2 })} ${nutrient.unit}`;
            tile.append(nutrientName, nutrientValue);

            if (nutrient.estimated) {
                const estimate = document.createElement('p');
                estimate.className = 'mt-0.5 text-[9px] text-amber-700';
                estimate.textContent = mealForm.dataset.estimatedLabel ?? 'Geschat';
                tile.append(estimate);
            }

            panel.append(tile);
        }
    };

    /** Returns the current ingredient rows in their visual order. */
    const rows = (): HTMLElement[] => [
        ...ingredientList.querySelectorAll<HTMLElement>('[data-ingredient-row]'),
    ];

    /** Recalculates the shared total panel from all selected ingredient amounts. */
    const updateTotalNutriments = (): void => {
        const totals = new Map<string, { value: number|null; unit: string; estimated: boolean }>();

        rows().forEach((row) => {
            const select = row.querySelector<HTMLSelectElement>('select[name^="ingredient_product_id_"]');
            const quantityInput = row.querySelector<HTMLInputElement>('input[name^="ingredient_quantity_"]');
            const rawInfo = select?.selectedOptions.item(0)?.dataset.productInfo;
            const amountText = quantityInput?.value.trim() ?? '';
            const amount = amountText === '' ? null : Number(amountText);

            if (rawInfo === undefined || rawInfo === '' || amount === null || !Number.isFinite(amount)) {
                return;
            }

            const product = JSON.parse(rawInfo) as {
                nutrients?: Record<string, { value: number|null; unit: string; estimated: boolean }>;
            };

            Object.entries(product.nutrients ?? {}).forEach(([name, nutrient]) => {
                const total = totals.get(name) ?? { value: null, unit: nutrient.unit, estimated: false };
                total.estimated ||= nutrient.estimated;

                if (nutrient.value !== null) {
                    total.value = (total.value ?? 0) + (nutrient.value / 100) * amount;
                }

                totals.set(name, total);
            });
        });

        mealForm.querySelectorAll<HTMLElement>('[data-total-nutriment-value]').forEach((valueElement) => {
            const name = valueElement.dataset.totalNutrimentValue ?? '';
            const total = totals.get(name);
            valueElement.textContent = total?.value === null || total === undefined
                ? '—'
                : `${total.value.toLocaleString('nl-NL', { maximumFractionDigits: 2 })} ${total.unit}`;

            const estimateElement = mealForm.querySelector<HTMLElement>(`[data-total-nutriment-estimated="${name}"]`);
            estimateElement?.classList.toggle('hidden', !total?.estimated);
        });
    };

    /**
     * Aligns every row's field names, IDs and labels with its current position.
     * It also prevents the final remaining ingredient from being removed.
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
                    /ingredient_(product_id|quantity|unit)_.*/,
                    `ingredient_$1_${index}`,
                );

                if (field.id.startsWith('ingredient_')) {
                    field.id = field.id.replace(
                        /ingredient_(product_id|quantity|unit)_.*/,
                        `ingredient_$1_${index}`,
                    );
                }
            });

            row.querySelectorAll<HTMLLabelElement>('label[for]').forEach((label) => {
                label.htmlFor = label.htmlFor.replace(
                    /ingredient_(product_id|quantity|unit)_.*/,
                    (match) => match.replace(/_.*/, `_${index}`),
                );
            });
        });

        rows().forEach(updateProductDetails);
        updateTotalNutriments();

        const onlyRow = rows().length === 1;

        rows().forEach((row) => {
            row.querySelectorAll<HTMLButtonElement>('[data-remove-ingredient]').forEach((button) => {
                button.disabled = onlyRow;
            });
        });
    };

    /**
     * Removes the clicked ingredient row while preserving at least one row.
     *
     * @param event Click delegated from the ingredient list.
     */
    const removeIngredient = (event: MouseEvent): void => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const removeButton = event.target.closest<HTMLButtonElement>('[data-remove-ingredient]');

        if (removeButton === null || rows().length === 1) {
            return;
        }

        removeButton.closest<HTMLElement>('[data-ingredient-row]')?.remove();
        reindexRows();
    };

    /** Adds and focuses a fresh ingredient row from the Blade template. */
    const addIngredientRow = (): void => {
        ingredientList.append(ingredientTemplate.content.cloneNode(true));
        reindexRows();
        rows().at(-1)?.querySelector<HTMLInputElement>('select[name^="ingredient_product_id_"]')?.focus();
    };

    ingredientList.addEventListener('click', removeIngredient);
    ingredientList.addEventListener('change', (event: Event) => {
        if (event.target instanceof HTMLSelectElement && event.target.name.startsWith('ingredient_product_id_')) {
            const row = event.target.closest<HTMLElement>('[data-ingredient-row]');
            if (row !== null) {
                updateProductDetails(row);
                updateTotalNutriments();
            }
        }
    });
    ingredientList.addEventListener('input', (event: Event) => {
        if (event.target instanceof HTMLInputElement && event.target.name.startsWith('ingredient_quantity_')) {
            const row = event.target.closest<HTMLElement>('[data-ingredient-row]');
            if (row !== null) {
                updateProductDetails(row);
                updateTotalNutriments();
            }
        }
    });
    addIngredient.addEventListener('click', addIngredientRow);
    reindexRows();
}
