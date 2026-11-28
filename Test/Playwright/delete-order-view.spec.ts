import {expect, test} from '@playwright/test';
import {adminPath, confirmDialog, deleteButton, openOrderInAdmin, placeOrder, setupShop} from './lib/delete-any-order';

test.describe('Delete order from the admin order view', () => {
    test('cancelling the confirmation keeps the order, confirming deletes it', async ({page}) => {
        const sku = 'deleteanyorder-view';
        await setupShop(page, sku);
        const orderId = await placeOrder(page, sku);

        await openOrderInAdmin(page, orderId);
        await deleteButton(page).click();
        await expect(confirmDialog(page)).toContainText('Are you sure you want to delete this order permanently?');
        await confirmDialog(page).getByRole('button', {name: 'Cancel'}).click();

        await expect(confirmDialog(page)).toHaveCount(0);
        await page.reload();
        await expect(page).toHaveURL(new RegExp(`sales/order/view/order_id/${orderId}/`));
        await expect(deleteButton(page)).toBeVisible();

        await deleteButton(page).click();
        await confirmDialog(page).getByRole('button', {name: 'OK'}).click();

        await expect(page.getByText('Removed order', {exact: true})).toBeVisible();
        await expect(page).toHaveURL(new RegExp(`/${adminPath()}/sales/order/(index/)?`));

        await openOrderInAdmin(page, orderId);
        await expect(deleteButton(page), 'The deleted order can still be opened').toHaveCount(0);
    });
});
