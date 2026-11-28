import {expect, test} from '@playwright/test';
import {adminPath, loginAsAdmin, placeOrder, setupShop} from './lib/delete-any-order';

test.describe('Delete Any Order overview page', () => {
    test('lists the order tables and fixes the database', async ({page}) => {
        const sku = 'deleteanyorder-overview';
        await setupShop(page, sku);
        await placeOrder(page, sku);

        await loginAsAdmin(page);
        await expect(page.locator(`a[href*="/deleteanyorder/index/index/"]`), 'Menu item').toHaveCount(1);

        await page.goto(`/${adminPath()}/deleteanyorder/index/index/`);
        await expect(page.locator('.page-title')).toContainText('Yireo DeleteAnyOrder');

        const table = page.locator('.admin__data-grid-wrap table.data-grid');
        for (const tableName of ['sales_order_grid', 'sales_order_item', 'sales_invoice', 'sales_shipment']) {
            await expect(table.locator('td', {hasText: new RegExp(`${tableName}$`)}).first()).toBeVisible();
        }

        await page.getByRole('button', {name: 'Fix Database'}).click();

        await expect(page.getByText('Fixed the database', {exact: true})).toBeVisible();
        await expect(page).toHaveURL(/deleteanyorder\/index\/index/);
    });
});
