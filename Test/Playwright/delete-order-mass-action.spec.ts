import {expect, test} from '@playwright/test';
import {
    confirmDialog,
    openMassActions,
    openOrderGrid,
    placeOrder,
    searchOrderGrid,
    selectGridRow,
    setupShop,
} from './lib/delete-any-order';

test.describe('Delete orders with the sales order grid mass action', () => {
    test('deletes the selected orders', async ({page}) => {
        const sku = 'deleteanyorder-mass-action';
        const keyword = `deleteanyordermass${Date.now()}`;
        const email = `${keyword}@example.com`;
        await setupShop(page, sku);
        await placeOrder(page, sku, email);
        await placeOrder(page, sku, email);

        await openOrderGrid(page);
        await searchOrderGrid(page, keyword);

        const rows = page.locator('.admin__data-grid-wrap tbody tr.data-row');
        await expect(rows).toHaveCount(2);
        for (const checkbox of await rows.locator('input.admin__control-checkbox').all()) {
            await selectGridRow(checkbox);
        }

        const actions = await openMassActions(page);
        await actions.filter({hasText: /^\s*Delete\s*$/}).click();
        await expect(confirmDialog(page)).toContainText('Delete selected items?');
        await confirmDialog(page).getByRole('button', {name: 'OK'}).click();

        await expect(page.getByText('Removed 2 orders', {exact: true})).toBeVisible();

        await searchOrderGrid(page, keyword);
        await expect(rows).toHaveCount(0);
        await searchOrderGrid(page, '');
    });
});
