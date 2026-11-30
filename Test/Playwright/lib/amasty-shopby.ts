import {test as baseTest, expect, Page} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';

/**
 * Category created by the fixture module Yireo_Webp2ForAmastyShopbyTestFixture, with products without an image so
 * that the JPEG placeholder (a static file that exists in every environment) is converted
 */
export const PRODUCT_LIST_URL = '/yireo-webp2-amasty-shopby.html';

export const defaultConfig = {
    'yireo_webp2/settings/enabled': 1,
    'yireo_webp2/settings/encoding': 'lossy',
    'yireo_webp2/settings/quality_level': 80,
    'yireo_nextgenimages/settings/enabled': 1,
    'yireo_nextgenimages/settings/convert_images': 1,
    'yireo_nextgenimages/settings/target_directory': 'same_as_source',
    'yireo_nextgenimages/settings/hash': 0,
    'dev/static/sign': 0,
};

const token = () => process.env.TEST_TOKEN;

export type ConfigurePayload = {
    config?: Record<string, any>;
    product?: boolean | Record<string, any>;
    [key: string]: any;
};

/**
 * Configure the store via the Loki_FunctionalTests endpoint, merging `defaultConfig` underneath `config`
 */
export async function configure(page: Page, payload: ConfigurePayload = {}) {
    const requestData = {
        ...payload,
        config: {...defaultConfig, ...(payload.config ?? {})},
    };

    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify(requestData),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const errors = [...(data.result?.theme?.errors ?? []), ...(data.result?.product?.errors ?? [])];
    if (errors.length > 0) {
        throw new Error('Configure error: ' + errors.join(', '));
    }
}

/**
 * The endpoint falls back to Magento/luma whenever `theme` is missing, so every configure call in a Hyva test must
 * go through this function
 */
export async function configureHyva(page: Page, payload: ConfigurePayload = {}) {
    try {
        await configure(page, {...payload, theme: HYVA_THEME});
    } catch (error) {
        const message = error instanceof Error ? error.message : String(error);
        baseTest.skip(message.includes(`Theme "${HYVA_THEME}" not found`), `Hyvä theme "${HYVA_THEME}" is not installed`);
        throw error;
    }
}

const productListUrl = (): string => PRODUCT_LIST_URL + '?nocache=' + Date.now() + Math.random();

/**
 * Open the product list twice: Static files (like the placeholder image) are only published once they are
 * requested and WebP images can only be generated for existing files. A unique parameter bypasses the FPC.
 */
export async function gotoProductList(page: Page) {
    await page.goto(productListUrl());
    const imageUrls = await productImages(page).evaluateAll(
        (images: HTMLImageElement[]) => images.map(image => image.src)
    );

    for (const imageUrl of imageUrls) {
        if (imageUrl.startsWith(new URL(page.url()).origin)) {
            await page.request.get(imageUrl);
        }
    }

    const response = await page.goto(productListUrl());
    baseTest.skip(response?.status() === 404, 'Fixture module Yireo_Webp2ForAmastyShopbyTestFixture is not installed');
    expect(response?.status(), 'Status of product list ' + PRODUCT_LIST_URL).toBe(200);
    await expect(productImages(page).first(), 'Product images of the fixture category').toBeAttached();
}

export function productImages(page: Page) {
    return page.locator('img.product-image-photo');
}

export async function getWebpSources(page: Page): Promise<string[]> {
    return page.locator('picture source[type="image/webp"]').evaluateAll(
        (sources: HTMLSourceElement[]) => sources.map(source => source.srcset)
    );
}

/**
 * Converting the placeholder image requires a working convertor (cwebp, GD or Imagick with WebP support)
 */
export async function skipWithoutWebpSources(page: Page) {
    baseTest.skip((await getWebpSources(page)).length === 0, 'No WebP convertor available on the server');
}

/**
 * Assert that every product image is wrapped in exactly one picture element with one WebP source that is actually
 * served as WebP and picked by the browser
 */
export async function expectProductImagesAsWebpPictures(page: Page) {
    const images = productImages(page);
    const count = await images.count();
    expect(count).toBeGreaterThan(0);

    for (let index = 0; index < count; index++) {
        const image = images.nth(index);
        const picture = image.locator('xpath=ancestor::picture[1]');
        await expect(picture, 'Picture of product image').toHaveCount(1);
        await expect(image.locator('xpath=ancestor::picture'), 'Nested pictures').toHaveCount(1);

        const source = picture.locator('source[type="image/webp"]');
        await expect(source, 'WebP source of product image').toHaveCount(1);

        const webpUrl = ((await source.getAttribute('srcset')) ?? '').trim().split(/\s+/)[0];
        expect(webpUrl).toMatch(/\.webp$/);

        const response = await page.request.get(webpUrl);
        expect(response.status(), `Status of ${webpUrl}`).toBe(200);
        expect(response.headers()['content-type']).toContain('image/webp');

        await image.scrollIntoViewIfNeeded();
        await expect.poll(
            () => image.evaluate((element: HTMLImageElement) => element.complete ? element.currentSrc : ''),
            {message: 'Browser picks the WebP image'}
        ).toMatch(/\.webp$/);
    }
}

/**
 * Fetch the product list as an Amasty Shopby AJAX request, returning the product list HTML or skipping the test
 * when no Amasty JSON response is returned (like with the CI-only stub of Amasty_Shopby)
 */
export async function fetchAmastyAjaxProductList(page: Page): Promise<string> {
    const response = await page.request.get(productListUrl() + '&shopbyAjax=1', {
        headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
    });

    let data: any = null;
    try {
        data = JSON.parse(await response.text());
    } catch (error) {
        data = null;
    }

    const html = data?.categoryProducts;
    baseTest.skip(typeof html !== 'string', 'No Amasty Shopby AJAX response (Amasty_Shopby is not fully installed)');

    return html as string;
}

export const test = baseTest.extend<{ pageErrors: string[] }>({
    pageErrors: async ({page}, use) => {
        const pageErrors: string[] = [];
        page.on('pageerror', error => pageErrors.push(error.message));
        await use(pageErrors);
    },
});

export {expect} from '@playwright/test';
