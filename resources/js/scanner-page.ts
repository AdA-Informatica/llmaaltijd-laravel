import type { BarcodeScannedDetail } from './barcode-scanner/types';
import type { DrawerStateChangedDetail } from './drawer/types';

type ProductResponse = {
    product: {
        barcode: string;
        name: string;
        nutrients: {
            energy: number | null;
            protein: number | null;
            carbohydrates: number | null;
            fat: number | null;
            sugars: number | null;
            salt: number | null;
        };
        estimated_fields: string[];
    };
};

/**
 * Connects the generic drawer lifecycle to the scanner page without coupling
 * either reusable component to the other.
 */
const page = document.querySelector<HTMLElement>('[data-scanner-page]');

if (page !== null) {
    const scanner = page.querySelector<HTMLElement>('[data-barcode-scanner]');

    if (scanner === null) {
        throw new Error('Scanner page is missing its barcode scanner.');
    }

    const productNutrition = page.querySelector<HTMLElement>(
        '[data-product-nutrition]',
    );

    const productBarcode = page.querySelector<HTMLElement>(
        '[data-product-barcode]',
    );

    const productName = page.querySelector<HTMLElement>(
        '[data-product-name]',
    );

    const scanAgainButton = page.querySelector<HTMLElement>(
        '[data-scan-again]',
    );

    const energy = page.querySelector<HTMLElement>(
        '[data-nutrient="energy"]',
    );

    const protein = page.querySelector<HTMLElement>(
        '[data-nutrient="protein"]',
    );

    const carbohydrates = page.querySelector<HTMLElement>(
        '[data-nutrient="carbohydrates"]',
    );

    const fat = page.querySelector<HTMLElement>(
        '[data-nutrient="fat"]',
    );

    const sugars = page.querySelector<HTMLElement>(
        '[data-nutrient="sugars"]',
    );

    const salt = page.querySelector<HTMLElement>(
        '[data-nutrient="salt"]',
    );

    /**
     * Pauses detection while the drawer covers the scanner, without releasing
     * the camera stream or destroying the scanner component.
     *
     * @param event Stable-state event emitted by the drawer component.
     */
    const syncScannerWithDrawer = (event: Event): void => {
        const drawerEvent = event as CustomEvent<DrawerStateChangedDetail>;

        scanner.dispatchEvent(
            new Event(
                drawerEvent.detail.state === 'expanded'
                    ? 'barcode-scanner:disable'
                    : 'barcode-scanner:enable',
            ),
        );
    };

    /**
     * Updates a nutrition value in the frontend.
     */
    const showValue = (
        element: HTMLElement | null,
        value: number | null,
    ): void => {
        if (element !== null) {
            element.textContent = value === null
                ? '-'
                : String(value);
        }
    };

    /**
     * Retrieves product information through Laravel.
     */
    const loadProduct = async (barcode: string): Promise<void> => {
        if (productNutrition !== null) {
            productNutrition.classList.remove('hidden');
        }

        if (productBarcode !== null) {
            productBarcode.textContent = barcode;
        }

        if (productName !== null) {
            productName.textContent = 'Product wordt opgehaald...';
        }

        try {
            const response = await fetch(
                `/api/products/barcode/${encodeURIComponent(barcode)}`,
                {
                    headers: {
                        Accept: 'application/json',
                    },
                },
            );

            if (!response.ok) {
                throw new Error('Product kon niet worden opgehaald.');
            }

            const data = await response.json() as ProductResponse;
            const product = data.product;

            if (productName !== null) {
                productName.textContent = product.name;
            }

            if (productBarcode !== null) {
                productBarcode.textContent = product.barcode;
            }

            showValue(
                energy,
                product.nutrients.energy,
            );

            showValue(
                protein,
                product.nutrients.protein,
            );

            showValue(
                carbohydrates,
                product.nutrients.carbohydrates,
            );

            showValue(
                fat,
                product.nutrients.fat,
            );

            showValue(
                sugars,
                product.nutrients.sugars,
            );

            showValue(
                salt,
                product.nutrients.salt,
            );
        } catch (error) {
            console.error(error);

            if (productName !== null) {
                productName.textContent = 'Product niet gevonden';
            }

            showValue(energy, null);
            showValue(protein, null);
            showValue(carbohydrates, null);
            showValue(fat, null);
            showValue(sugars, null);
            showValue(salt, null);
        }
    };

    /**
     * Handles a barcode confirmed by the scanner.
     *
     * @param event Barcode event emitted by the scanner component.
     */
    const handleBarcodeScanned = (event: Event): void => {
        const barcodeEvent = event as CustomEvent<BarcodeScannedDetail>;
        const barcode = barcodeEvent.detail.barcode;

        console.log('Barcode gescand:', barcode);

        void loadProduct(barcode);
    };

    /**
     * Resets the product result and starts the barcode scanner again.
     */
    const handleScanAgain = (): void => {
        if (productNutrition !== null) {
            productNutrition.classList.add('hidden');
        }

        if (productName !== null) {
            productName.textContent = 'Product';
        }

        if (productBarcode !== null) {
            productBarcode.textContent = '-';
        }

        showValue(energy, null);
        showValue(protein, null);
        showValue(carbohydrates, null);
        showValue(fat, null);
        showValue(sugars, null);
        showValue(salt, null);

        scanner.dispatchEvent(
            new Event('barcode-scanner:disable'),
        );

        scanner.dispatchEvent(
            new Event('barcode-scanner:enable'),
        );
    };

    page.addEventListener(
        'drawer-state-changed',
        syncScannerWithDrawer,
    );

    page.addEventListener(
        'barcode-scanned',
        handleBarcodeScanned,
    );

    scanAgainButton?.addEventListener(
        'click',
        handleScanAgain,
    );
}
