import {expect, test} from '@playwright/test';
import {
    configure,
    deleteButton,
    openMassActions,
    openOrderGrid,
    openOrderInAdmin,
    placeOrder,
    RESTRICTED_ADMIN_USER,
    setupShop,
} from './lib/delete-any-order';

test.describe('Delete order permission', () => {
    test('an admin without the delete permission cannot delete orders', async ({page}) => {
        const sku = 'deleteanyorder-acl';
        await setupShop(page, sku);
        await configure(page, {adminUser: RESTRICTED_ADMIN_USER});
        const orderId = await placeOrder(page, sku);

        await openOrderInAdmin(page, orderId, RESTRICTED_ADMIN_USER);
        await expect(page.locator('.page-title')).toBeVisible();
        await expect(deleteButton(page)).toHaveCount(0);

        await openOrderGrid(page, RESTRICTED_ADMIN_USER);
        const actions = await openMassActions(page);
        await expect(actions.first()).toBeVisible();
        await expect(actions.filter({hasText: /^\s*Delete\s*$/})).toHaveCount(0);
    });
});
