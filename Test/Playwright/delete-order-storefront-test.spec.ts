import {test} from '@playwright/test';
import {LUMA_THEME} from './lib/delete-any-order';
import {defineStorefrontTests} from './lib/delete-order-storefront-tests';

test.describe('Deleted orders on the storefront (Luma)', () => {
    defineStorefrontTests(LUMA_THEME);
});
