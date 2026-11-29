import {
    test,
    expect,
    configureHyva,
    gotoProductList,
    productImages,
    getWebpSources,
    skipWithoutWebpSources,
    expectProductImagesAsWebpPictures,
    fetchAmastyAjaxProductList,
} from '@yireo-webp2-amasty-shopby/amasty-shopby';

test.describe('WebP images in the Amasty Shopby product list (Hyva)', function () {
    test('wraps product images in a single picture with a WebP source', async function ({page, pageErrors}) {
        await configureHyva(page);
        await gotoProductList(page);
        await skipWithoutWebpSources(page);

        await expectProductImagesAsWebpPictures(page);
        expect(pageErrors).toEqual([]);
    });

    test('does not add WebP sources when NextGenImages is disabled', async function ({page}) {
        await configureHyva(page, {config: {'yireo_nextgenimages/settings/enabled': 0}});

        const webpRequests: string[] = [];
        page.on('request', request => {
            if (request.url().endsWith('.webp')) {
                webpRequests.push(request.url());
            }
        });

        await gotoProductList(page);

        await expect(productImages(page).first()).toBeAttached();
        expect(await getWebpSources(page)).toHaveLength(0);
        expect(webpRequests).toEqual([]);
    });

    test('adds WebP sources to the product list of an Amasty AJAX response', async function ({page}) {
        await configureHyva(page);
        await gotoProductList(page);
        await skipWithoutWebpSources(page);

        const html = await fetchAmastyAjaxProductList(page);

        expect(html).toContain('<picture');
        expect(html).toContain('type="image/webp"');
        expect(html).not.toMatch(/<picture[^>]*>\s*<picture/);
    });
});
