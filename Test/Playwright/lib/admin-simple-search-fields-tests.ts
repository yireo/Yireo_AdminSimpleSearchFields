import {
    test,
    expect,
    configure,
    configureAdminUser,
    createTestData,
    getAdminUser,
    loginAsAdmin,
    gotoGrid,
    gridUrl,
    getRows,
    getTable,
    getSearchInput,
    getSearchButton,
    preview,
    captureGridEvents,
    getGridEvents,
    adminPath,
    GridType,
    GRID_TYPES,
    ALL_RESOURCES,
    PRODUCT_ONLY_RESOURCES,
    TestData,
} from './admin-simple-search-fields';

const headers: Record<GridType, string[]> = {
    customer: ['ID', 'First name', 'Last name', 'Email', 'Actions'],
    order: ['ID', 'Increment ID', 'Actions'],
    product: ['ID', 'SKU', 'Name', 'Actions'],
};

/**
 * Shared test cases for Luma and Hyva, so both storefront themes are covered with the very same assertions
 */
export function defineAdminSimpleSearchFieldsTests(theme: string) {
    const adminUser = getAdminUser(theme);
    let data: TestData;
    let incrementId: string;

    const searchTerm = (type: GridType): string => ({
        customer: data.lastname,
        order: incrementId,
        product: data.sku,
    })[type];

    const expectedText = (type: GridType): string => ({
        customer: data.email,
        order: incrementId,
        product: data.productName,
    })[type];

    test.beforeAll(async function ({browser}) {
        const page = await browser.newPage();
        await configureAdminUser(page, theme, adminUser, ALL_RESOURCES);
        data = await createTestData(page, theme);

        await loginAsAdmin(page, adminUser);
        const orderPreview = await preview(page, 'order', data.orderId);
        incrementId = orderPreview.text.replace(/ \(\d+\)$/, '');
        expect(orderPreview.text).toBe(`${incrementId} (${data.orderId})`);
        await page.close();
    });

    test.describe('as an admin with access', function () {
        test.beforeEach(async function ({page}) {
            await loginAsAdmin(page, adminUser);
        });

        for (const type of GRID_TYPES) {
            test(`renders the ${type} grid without the admin menu`, async function ({page}) {
                const pageErrors: string[] = [];
                page.on('pageerror', error => pageErrors.push(error.message));

                await gotoGrid(page, type);

                await expect(getTable(page, type).locator('thead th')).toHaveText(headers[type]);
                await expect(getSearchInput(page, type)).toBeVisible();
                await expect(page.locator('.admin__menu')).toHaveCount(0);
                expect(pageErrors, 'JavaScript errors').toEqual([]);
            });

            test(`searches the ${type} grid`, async function ({page}) {
                await gotoGrid(page, type, {search: searchTerm(type)});

                await expect(getRows(page, type)).toHaveCount(1);
                await expect(getRows(page, type).first()).toContainText(expectedText(type));
                await expect(getSearchInput(page, type)).toHaveValue(searchTerm(type));

                await gotoGrid(page, type, {search: 'does-not-exist-' + Date.now()});
                await expect(getRows(page, type)).toHaveCount(0);
                await expect(getTable(page, type).locator('tbody')).toContainText('No items found');
            });

            test(`selecting a row in the ${type} grid sends the close and value events`, async function ({page}) {
                await captureGridEvents(page);
                await gotoGrid(page, type, {search: searchTerm(type), field_id: `${type}_id`, modal_id: `${type}_id-search-modal`});

                const row = getRows(page, type).first();
                const itemId = parseInt((await row.getAttribute('data-item-id'))!, 10);
                await row.getByRole('button', {name: 'Select'}).click();

                expect(await getGridEvents(page)).toEqual([
                    {type: 'simple_search_grid.modal.close', detail: {modalId: `${type}_id-search-modal`}},
                    {
                        type: 'simple_search_grid.value.change',
                        detail: {modalId: `${type}_id-search-modal`, fieldId: `${type}_id`, itemId},
                    },
                ]);
            });

            test(`the ${type} search box sends a search event`, async function ({page}) {
                await captureGridEvents(page);
                await gotoGrid(page, type, {field_id: `${type}_id`});

                const input = getSearchInput(page, type);
                await input.fill('foo bar');
                await input.dispatchEvent('change');
                await getSearchButton(page, type).click();

                const events = await getGridEvents(page);
                expect(events.length).toBeGreaterThanOrEqual(2);
                for (const event of events) {
                    expect(event).toEqual({type: 'simple_search_grid.search', detail: {search: 'foo bar', fieldId: `${type}_id`}});
                }
            });

            test(`the ${type} preview returns no data for an invalid ID`, async function ({page}) {
                expect(await preview(page, type, '0')).toEqual({text: 'No data found'});
            });
        }

        test('pages through the product grid', async function ({page}) {
            await configure(page, theme, {
                product: {sku: `page2-${data.orderId}`, name: `${data.productName} Page 2`, price: 10, qty: 1},
            });
            const params = {search: data.productName, limit: '1'};
            await gotoGrid(page, 'product', {...params, page: '1'});
            await expect(getRows(page, 'product')).toHaveCount(1);
            const first = await getRows(page, 'product').first().getAttribute('data-item-id');

            await gotoGrid(page, 'product', {...params, page: '2'});
            await expect(getRows(page, 'product')).toHaveCount(1);
            expect(await getRows(page, 'product').first().getAttribute('data-item-id')).not.toBe(first);
        });

        test('previews the created customer and product', async function ({page}) {
            await gotoGrid(page, 'customer', {search: data.email});
            const customerId = (await getRows(page, 'customer').first().getAttribute('data-item-id'))!;
            const customer = await preview(page, 'customer', customerId);
            expect(customer).toEqual({text: `Simple ${data.lastname} <${data.email}>`});

            await gotoGrid(page, 'product', {search: data.sku});
            const productId = (await getRows(page, 'product').first().getAttribute('data-item-id'))!;
            expect(await preview(page, 'product', productId)).toEqual({text: `${data.productName} (${data.sku})`});
        });

        test('does not execute scripts from request parameters', async function ({page}) {
            const dialogs: string[] = [];
            page.on('dialog', async dialog => {
                dialogs.push(dialog.message());
                await dialog.dismiss();
            });

            const payload = `x');alert(1);//"><img src=x onerror=alert(2)>`;
            await gotoGrid(page, 'product', {search: payload, field_id: payload, modal_id: payload});
            await expect(getSearchInput(page, 'product')).toHaveValue(payload);

            await getSearchButton(page, 'product').click();
            expect(dialogs).toEqual([]);
        });
    });

    test.describe('as an admin without access', function () {
        const restrictedUser = getAdminUser(theme, 'products');

        test.beforeEach(async function ({page}) {
            await configureAdminUser(page, theme, restrictedUser, PRODUCT_ONLY_RESOURCES);
            await loginAsAdmin(page, restrictedUser);
        });

        test('is denied the customer and order grids, but can open the product grid', async function ({page}) {
            for (const type of ['customer', 'order'] as GridType[]) {
                const response = await page.goto(gridUrl(type, {search: searchTerm(type)}));
                expect(response!.status(), `${type} grid status`).toBe(403);
                await expect(page.locator('.data-grid-search-control')).toHaveCount(0);
                await expect(page.getByText(expectedText(type))).toHaveCount(0);
            }

            await gotoGrid(page, 'product', {search: data.sku});
            await expect(getRows(page, 'product')).toHaveCount(1);
        });
    });

    test('redirects visitors that are not logged in to the admin login', async function ({page}) {
        await page.goto(gridUrl('customer', {search: data.lastname}));

        await expect(page.locator('#username')).toBeVisible();
        await expect(page.locator('.data-grid-search-control')).toHaveCount(0);
        await expect(page.getByText(data.email)).toHaveCount(0);
    });

    test('does not expose the routes or the script on the storefront', async function ({page}) {
        for (const path of ['/simple_search/grid/customer/', '/simple_search/preview/product/']) {
            const response = await page.goto(path);
            expect(response!.status(), path).toBe(404);
            await expect(page.locator('.data-grid-search-control')).toHaveCount(0);
        }

        const response = await page.goto('/');
        expect(response!.status()).toBe(200);
        expect(await response!.text()).not.toContain('yireoAdminSimpleSearchFields');
        expect(page.url()).not.toContain('/' + adminPath() + '/');
    });
}
