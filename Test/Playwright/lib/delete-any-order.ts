import {APIResponse, expect, Locator, Page, test} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export type AdminUser = {
    username: string,
    password: string,
    email: string,
    firstname: string,
    lastname: string,
    resources: string[],
};

export type Customer = {
    email: string,
    password: string,
    firstname: string,
    lastname: string,
};

export const ADMIN_USER: AdminUser = {
    username: 'deleteanyorder_admin',
    password: process.env.DELETEANYORDER_ADMIN_PASSWORD || 'P@ssw0rd1234x',
    email: 'deleteanyorder_admin@example.com',
    firstname: 'Delete',
    lastname: 'AnyOrder',
    resources: [
        'Magento_Backend::admin',
        'Magento_Sales::sales',
        'Magento_Sales::sales_operation',
        'Magento_Sales::sales_order',
        'Magento_Sales::actions',
        'Magento_Sales::actions_view',
        'Magento_Backend::system',
        'Magento_Backend::tools',
        'Yireo_DeleteAnyOrder2::index',
        'Yireo_DeleteAnyOrder2::fix',
        'Yireo_DeleteAnyOrder2::delete_order',
    ],
};

export const RESTRICTED_ADMIN_USER: AdminUser = {
    ...ADMIN_USER,
    username: 'deleteanyorder_restricted',
    email: 'deleteanyorder_restricted@example.com',
    resources: ADMIN_USER.resources.filter(resource => resource !== 'Yireo_DeleteAnyOrder2::delete_order'),
};

export const SHOP_CONFIG = {
    'carriers/flatrate/active': 1,
    'carriers/flatrate/type': 'O',
    'carriers/flatrate/price': 5,
    'payment/checkmo/active': 1,
    'admin/security/use_form_key': 0,
};

const address = {
    firstname: 'John',
    lastname: 'Doe',
    street: ['Main Street 1'],
    city: 'Amsterdam',
    postcode: '1000AA',
    country_id: 'NL',
    telephone: '0123456789',
    email: 'john.doe@example.com',
};

export const adminPath = (): string => (process.env.ADMIN_PATH ?? '').trim().replace(/^\/+|\/+$/g, '') || 'admin';

export async function configure(page: Page, payload: Record<string, any>) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + process.env.TEST_TOKEN, {
        form: {config: JSON.stringify(payload)},
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    expect(data.error, 'Configure error').toBeFalsy();
    return data.result ?? {};
}

/**
 * Configure the shop with a salable product, the admin user and optionally a theme and a logged in customer
 */
export async function setupShop(page: Page, sku: string, options: {theme?: string, customer?: Customer, qty?: number} = {}) {
    const payload: Record<string, any> = {
        product: {sku, name: 'DeleteAnyOrder Product', price: 10, qty: options.qty ?? 100, tax_class_id: 0},
        adminUser: ADMIN_USER,
        config: SHOP_CONFIG,
    };

    if (options.theme) {
        payload.theme = options.theme;
    }

    if (options.customer) {
        payload.customer = options.customer;
    }

    const result = await configure(page, payload);
    expect(result.product?.errors ?? [], 'Product could not be created').toEqual([]);

    const themeErrors: string[] = result.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${options.theme}" is not installed`);
    expect(themeErrors, 'Theme errors').toEqual([]);

    return result;
}

async function rest(page: Page, path: string, data?: Record<string, any>, token?: string): Promise<APIResponse> {
    return page.request.post('/rest/default/V1/' + path, {
        data: data ?? {},
        headers: token ? {Authorization: 'Bearer ' + token} : {},
    });
}

async function restJson(page: Page, path: string, data?: Record<string, any>, token?: string) {
    const response = await rest(page, path, data, token);
    const body = await response.text();
    expect(response.ok(), `REST ${path} failed: ${body.slice(0, 500)}`).toBeTruthy();
    return JSON.parse(body);
}

/**
 * Add the product to a new guest cart; this fails when the product is not salable anymore
 */
export async function addToNewCart(page: Page, sku: string): Promise<{cartId: string, response: APIResponse}> {
    const cartId = await restJson(page, 'guest-carts');
    const response = await rest(page, `guest-carts/${cartId}/items`, {
        cartItem: {sku, qty: 1, quote_id: cartId},
    });

    return {cartId, response};
}

/**
 * Place an order through the guest REST API (so with any checkout) and return its entity ID
 */
export async function placeOrder(page: Page, sku: string, email: string = address.email): Promise<string> {
    const {cartId, response} = await addToNewCart(page, sku);
    expect(response.ok(), `Adding ${sku} to the cart failed: ${(await response.text()).slice(0, 500)}`).toBeTruthy();

    const orderAddress = {...address, email};
    await restJson(page, `guest-carts/${cartId}/shipping-information`, {
        addressInformation: {
            shipping_address: orderAddress,
            billing_address: orderAddress,
            shipping_carrier_code: 'flatrate',
            shipping_method_code: 'flatrate',
        },
    });

    const orderId = await restJson(page, `guest-carts/${cartId}/payment-information`, {
        email,
        paymentMethod: {method: 'checkmo'},
        billingAddress: orderAddress,
    });

    return String(orderId);
}

/**
 * Place an order through the customer REST API and return its entity ID
 */
export async function placeCustomerOrder(page: Page, sku: string, customer: Customer): Promise<string> {
    const token = await restJson(page, 'integration/customer/token', {
        username: customer.email,
        password: customer.password,
    });

    const cartId = await restJson(page, 'carts/mine', {}, token);
    await restJson(page, 'carts/mine/items', {cartItem: {sku, qty: 1, quote_id: String(cartId)}}, token);

    const orderAddress = {...address, firstname: customer.firstname, lastname: customer.lastname, email: customer.email};
    await restJson(page, 'carts/mine/shipping-information', {
        addressInformation: {
            shipping_address: orderAddress,
            billing_address: orderAddress,
            shipping_carrier_code: 'flatrate',
            shipping_method_code: 'flatrate',
        },
    }, token);

    const orderId = await restJson(page, 'carts/mine/payment-information', {
        paymentMethod: {method: 'checkmo'},
        billingAddress: orderAddress,
    }, token);

    return String(orderId);
}

export async function loginAsCustomer(page: Page, customer: Customer) {
    await page.goto('/customer/account/login/');

    const form = page.locator('form:has(input[name="login[username]"])').first();
    await form.locator('input[name="login[username]"]').fill(customer.email);
    await form.locator('input[name="login[password]"]').fill(customer.password);
    await form.locator('button[type="submit"]').first().click();

    await expect(page, 'Customer login failed').not.toHaveURL(/customer\/account\/login/);
}

export function guestAddress() {
    return {...address};
}

export async function loginAsAdmin(page: Page, user: AdminUser = ADMIN_USER) {
    await page.goto('/' + adminPath() + '/');

    const usernameField = page.locator('#username');
    if (await usernameField.count() === 0) {
        return;
    }

    await usernameField.fill(user.username);
    await page.locator('#login').fill(user.password);
    await page.locator('.action-login').click();
    await expect(page.locator('#username'), 'Admin login failed').toHaveCount(0);
}

export async function openOrderInAdmin(page: Page, orderId: string, user: AdminUser = ADMIN_USER) {
    await loginAsAdmin(page, user);
    await page.goto(`/${adminPath()}/sales/order/view/order_id/${orderId}/`);
}

export function deleteButton(page: Page) {
    return page.getByRole('button', {name: 'Delete', exact: true});
}

export function confirmDialog(page: Page) {
    return page.locator('.modal-popup.confirm._show');
}

export async function getIncrementIdInAdmin(page: Page, orderId: string): Promise<string> {
    await openOrderInAdmin(page, orderId);
    const title = (await page.locator('.page-title').first().textContent()) ?? '';
    const incrementId = title.replace('#', '').trim();
    expect(incrementId, 'Order increment ID').not.toBe('');

    return incrementId;
}

export async function openOrderGrid(page: Page, user: AdminUser = ADMIN_USER) {
    await loginAsAdmin(page, user);
    await page.goto(`/${adminPath()}/sales/order/`);
    await expect(page.locator('.admin__data-grid-outer-wrap')).toBeVisible();
    await expect(page.locator('.admin__data-grid-loading-mask')).toBeHidden({timeout: 30000});
}

export async function searchOrderGrid(page: Page, keyword: string) {
    const search = page.getByRole('textbox', {name: 'Search by keyword'}).first();
    await search.fill(keyword);
    await search.press('Enter');
    await expect(page.locator('.admin__data-grid-loading-mask')).toBeHidden({timeout: 30000});
}

export async function openMassActions(page: Page) {
    const wrap = page.locator('.admin__data-grid-header .action-select-wrap').first();
    await wrap.getByRole('button', {name: 'Actions', exact: true}).click();
    return wrap.locator('.action-menu-item');
}

/**
 * Select a grid row; the checkbox is covered by its label, so a real mouse click would toggle it twice
 */
export async function selectGridRow(checkbox: Locator) {
    await checkbox.dispatchEvent('click');
    await expect(checkbox).toBeChecked();
}

/**
 * Try to delete the order with a plain GET request (like a CSRF attack would do)
 */
export async function deleteOrderWithGetRequest(page: Page, orderId: string) {
    await loginAsAdmin(page);
    await page.goto(`/${adminPath()}/deleteanyorder/order/delete/order_id/${orderId}/`);
}

export async function deleteOrderInAdmin(page: Page, orderId: string) {
    await loginAsAdmin(page);
    await page.goto(`/${adminPath()}/sales/order/view/order_id/${orderId}/`);

    await deleteButton(page).click();
    const dialog = confirmDialog(page);
    await expect(dialog).toContainText('Are you sure you want to delete this order permanently?');
    await dialog.getByRole('button', {name: 'OK'}).click();

    await expect(page.getByText('Removed order', {exact: true})).toBeVisible();
}
