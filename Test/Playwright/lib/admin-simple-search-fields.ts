import {test, expect, Locator, Page} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export type GridType = 'customer' | 'order' | 'product';

export const GRID_TYPES: GridType[] = ['customer', 'order', 'product'];

export const ALL_RESOURCES = [
    'Magento_Backend::admin',
    'Magento_Backend::dashboard',
    'Magento_Customer::customer',
    'Magento_Customer::manage',
    'Magento_Sales::sales',
    'Magento_Sales::sales_operation',
    'Magento_Sales::sales_order',
    'Magento_Sales::actions',
    'Magento_Sales::actions_view',
    'Magento_Catalog::catalog',
    'Magento_Catalog::catalog_inventory',
    'Magento_Catalog::products',
];

export const PRODUCT_ONLY_RESOURCES = [
    'Magento_Backend::admin',
    'Magento_Backend::dashboard',
    'Magento_Catalog::catalog',
    'Magento_Catalog::catalog_inventory',
    'Magento_Catalog::products',
];

const env = (name: string): string => (process.env[name] ?? '').trim();

export const adminPath = (): string => env('ADMIN_PATH').replace(/^\/+|\/+$/g, '') || 'admin';

export const uniqueId = (): string => `${Date.now()}${Math.floor(Math.random() * 10000)}`;

export type AdminUser = {username: string, password: string, email: string, firstname: string, lastname: string};

export function getAdminUser(theme: string, suffix: string = 'full'): AdminUser {
    const slug = theme.replace(/[^a-z0-9]+/gi, '_').toLowerCase() + '_' + suffix;
    return {
        username: `simplesearch_${slug}`,
        password: env('ADMIN_SIMPLE_SEARCH_ADMIN_PASSWORD') || 'P@ssw0rd1234x',
        email: `simplesearch_${slug}@example.com`,
        firstname: 'SimpleSearch',
        lastname: slug,
    };
}

export type TestData = {sku: string, productName: string, email: string, lastname: string, orderId: string};

const address = {
    firstname: 'Simple',
    lastname: 'Search',
    street: ['Main Street 1'],
    city: 'Amsterdam',
    postcode: '1000AA',
    country_id: 'NL',
    telephone: '0123456789',
    email: 'simple.search@example.com',
};

/**
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configure(page: Page, theme: string, payload: Record<string, any> = {}) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + env('TEST_TOKEN'), {
        form: {
            config: JSON.stringify({
                theme,
                ...payload,
                config: {
                    'admin/security/use_form_key': 0,
                    'carriers/flatrate/active': 1,
                    'carriers/flatrate/type': 'O',
                    'carriers/flatrate/price': 5,
                    'payment/checkmo/active': 1,
                    ...(payload.config ?? {}),
                },
            }),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    expect(data.error, 'Configure error').toBeFalsy();

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
    expect(data.result?.adminUser?.[0]?.errors ?? [], 'Configure admin user errors').toEqual([]);
    expect(data.result?.product?.errors ?? [], 'Configure product errors').toEqual([]);
    expect(data.result?.customer?.errors ?? [], 'Configure customer errors').toEqual([]);

    return data.result ?? {};
}

export async function configureAdminUser(page: Page, theme: string, adminUser: AdminUser, resources: string[]) {
    await configure(page, theme, {adminUser: {...adminUser, resources}});
}

/**
 * Create a product, a customer and an order with unique values, so each grid has an entity to find
 */
export async function createTestData(page: Page, theme: string): Promise<TestData> {
    const id = uniqueId();
    const sku = `simplesearch-${id}`;
    const productName = `SimpleSearch Product ${id}`;
    const email = `simplesearch-${id}@example.com`;
    const lastname = `Searcher${id}`;

    await configure(page, theme, {
        product: {sku, name: productName, price: 10, qty: 100, tax_class_id: 0},
        customer: {email, password: 'P@ssw0rd1234x', firstname: 'Simple', lastname},
    });

    const orderId = await placeOrder(page, sku);

    return {sku, productName, email, lastname, orderId};
}

async function restJson(page: Page, path: string, data?: Record<string, any>) {
    const response = await page.request.post('/rest/default/V1/' + path, {data: data ?? {}});
    const body = await response.text();
    expect(response.ok(), `REST ${path} failed: ${body.slice(0, 500)}`).toBeTruthy();
    return JSON.parse(body);
}

async function placeOrder(page: Page, sku: string): Promise<string> {
    const cartId = await restJson(page, 'guest-carts');
    await restJson(page, `guest-carts/${cartId}/items`, {cartItem: {sku, qty: 1, quote_id: cartId}});
    await restJson(page, `guest-carts/${cartId}/shipping-information`, {
        addressInformation: {
            shipping_address: address,
            billing_address: address,
            shipping_carrier_code: 'flatrate',
            shipping_method_code: 'flatrate',
        },
    });

    const orderId = await restJson(page, `guest-carts/${cartId}/payment-information`, {
        email: address.email,
        paymentMethod: {method: 'checkmo'},
        billingAddress: address,
    });

    return String(orderId);
}

export async function loginAsAdmin(page: Page, adminUser: AdminUser) {
    await page.goto('/' + adminPath() + '/');

    const usernameField = page.locator('#username');
    if (await usernameField.count() === 0) {
        return;
    }

    await usernameField.fill(adminUser.username);
    await page.locator('#login').fill(adminUser.password);
    await page.locator('.action-login').click();
    await expect(page.locator('#login'), 'Admin login failed').toHaveCount(0);
}

export function gridUrl(type: GridType, params: Record<string, string> = {}): string {
    const query = new URLSearchParams(params).toString();
    return `/${adminPath()}/simple_search/grid/${type}/` + (query ? '?' + query : '');
}

export async function gotoGrid(page: Page, type: GridType, params: Record<string, string> = {}) {
    const url = gridUrl(type, params);
    const response = await page.goto(url);
    expect(response, 'Grid response').not.toBeNull();
    expect(response!.status(), 'Grid status').toBe(200);
    await expect(page).toHaveURL(url);
    await expect(getTable(page, type)).toBeVisible();

    return response!;
}

export function getTable(page: Page, type: GridType): Locator {
    return page.locator(`#${type}-search-grid-table`);
}

export function getRows(page: Page, type: GridType): Locator {
    return getTable(page, type).locator('tbody tr[data-item-id]');
}

export function getSearchInput(page: Page, type: GridType): Locator {
    return page.locator(`#${type}-search-grid-search-search-input`);
}

export function getSearchButton(page: Page, type: GridType): Locator {
    return page.locator(`#${type}-search-grid-search-search-button`);
}

/**
 * Post to the preview endpoint with the form key of the Admin Panel, like the field does when its value changes
 */
export async function preview(page: Page, type: GridType, id: string): Promise<Record<string, string>> {
    if (!page.url().includes('/' + adminPath() + '/') || page.url().includes('/simple_search/')) {
        await page.goto('/' + adminPath() + '/admin/dashboard/');
    }

    const formKey = await page.evaluate(() => (window as any).FORM_KEY as string | undefined);
    expect(formKey, 'Admin form key').toBeTruthy();

    const response = await page.request.post(`/${adminPath()}/simple_search/preview/${type}/`, {
        form: {form_key: formKey!, id},
        headers: {'X-Requested-With': 'XMLHttpRequest'},
    });
    expect(response.status(), 'Preview status').toBe(200);

    return JSON.parse(await response.text());
}

export type GridEvent = {type: string, detail: Record<string, any>};

/**
 * Record the CustomEvents that the grid dispatches on window.top, which is the page itself when opened directly
 */
export async function captureGridEvents(page: Page) {
    await page.addInitScript(() => {
        const events: Array<{type: string, detail: any}> = [];
        (window as any).__simpleSearchEvents = events;
        for (const type of ['simple_search_grid.search', 'simple_search_grid.modal.close', 'simple_search_grid.value.change']) {
            window.addEventListener(type, (event: Event) => {
                events.push({type, detail: (event as CustomEvent).detail});
            });
        }
    });
}

export async function getGridEvents(page: Page): Promise<GridEvent[]> {
    return page.evaluate(() => (window as any).__simpleSearchEvents ?? []);
}

export {test, expect};
