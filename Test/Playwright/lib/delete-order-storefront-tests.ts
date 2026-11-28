import {expect, Page, test} from '@playwright/test';
import {
    Customer,
    deleteOrderInAdmin,
    getIncrementIdInAdmin,
    guestAddress,
    loginAsCustomer,
    placeCustomerOrder,
    placeOrder,
    setupShop,
} from './delete-any-order';

const SKU = 'deleteanyorder-storefront';

function orderLink(page: Page, orderId: string) {
    return page.locator(`a[href*="/sales/order/view/order_id/${orderId}/"]`);
}

async function lookupGuestOrder(page: Page, incrementId: string, email: string) {
    const address = guestAddress();
    await page.goto('/sales/guest/form/');

    const form = page.locator('form:has(input[name="oar_order_id"])');
    await form.locator('input[name="oar_order_id"]').fill(incrementId);
    await form.locator('input[name="oar_billing_lastname"]').fill(address.lastname);
    await form.locator('select[name="oar_type"]').selectOption('email');
    await form.locator('input[name="oar_email"]').fill(email);
    await form.locator('button[type="submit"]').click();
    await page.waitForLoadState();
}

/**
 * Shared storefront test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineStorefrontTests(theme: string) {
    test('a deleted order disappears from the customer account', async ({page}) => {
        const customer: Customer = {
            email: 'deleteanyorder-customer@example.com',
            password: 'P@ssw0rd1234x',
            firstname: 'Delete',
            lastname: 'Customer',
        };

        await setupShop(page, SKU, {theme, customer});
        const orderId = await placeCustomerOrder(page, SKU, customer);
        await loginAsCustomer(page, customer);

        await page.goto('/sales/order/history/');
        await expect(orderLink(page, orderId).first(), 'The order is listed in My Orders').toBeVisible();

        await deleteOrderInAdmin(page, orderId);

        await page.goto('/sales/order/history/');
        await expect(page).toHaveURL(/sales\/order\/history/);
        await expect(orderLink(page, orderId), 'The deleted order is still listed in My Orders').toHaveCount(0);

        const response = await page.goto(`/sales/order/view/order_id/${orderId}/`);
        expect(response?.status() ?? 0, 'Opening the deleted order fails with a server error').toBeLessThan(500);
        await expect(page.locator('body')).not.toContainText('Exception');
        await expect(page.locator('.order-items, .order-details-items')).toHaveCount(0);
    });

    test('a deleted guest order can no longer be looked up', async ({page}) => {
        const email = `deleteanyorder-guest-${Date.now()}@example.com`;
        await setupShop(page, SKU, {theme});
        const orderId = await placeOrder(page, SKU, email);
        const incrementId = await getIncrementIdInAdmin(page, orderId);

        await lookupGuestOrder(page, incrementId, email);
        await expect(page.locator('body'), 'The guest order can be looked up').toContainText(incrementId);

        await deleteOrderInAdmin(page, orderId);

        await page.context().clearCookies({name: 'guest-view'});
        await lookupGuestOrder(page, incrementId, email);
        await expect(page.getByText('You entered incorrect data. Please try again.')).toBeVisible();
    });
}
