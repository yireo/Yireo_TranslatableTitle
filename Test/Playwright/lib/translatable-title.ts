import {test, expect, Page, Locator} from '@playwright/test';

export const LUMA_THEME = 'Magento/luma';
export const HYVA_THEME = 'Hyva/default-csp';

export const TRANSLATE_TITLE_PATH = 'design/header/translate_title';

export const paths = {
    cmsPage: '/tt-test-page',
    metaPage: '/tt-meta-page',
    untranslatedPage: '/tt-untranslated-page',
    product: '/tt-test-product.html',
    search: '/catalogsearch/result/',
    plainTitlePage: '/tt-fixture/',
};

export const phrases = {
    source: 'TT Source Title',
    translated: 'TT Translated Title',
    metaTranslated: 'TT Meta Translated',
    untranslated: 'TT Untranslated Title',
    chainSource: 'TT Chain Source',
    chainMiddle: 'TT Chain Middle',
    chainEnd: 'TT Chain End',
};

const token = () => process.env.TEST_TOKEN;

/**
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configure(page: Page, theme: string, config: Record<string, string | number> = {}) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify({theme, config}),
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

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

/**
 * A unique query parameter makes sure that no page is served from the full page cache after a configuration change
 */
export async function openPage(page: Page, path: string, query: Record<string, string> = {}) {
    const params = new URLSearchParams({...query, tt: Date.now().toString()});
    const response = await page.goto(path + '?' + params.toString(), {waitUntil: 'load'});
    expect(response, `Response of ${path}`).not.toBeNull();
    expect(response!.status(), `Status of ${path} (is Yireo_TranslatableTitleTestFixture enabled?)`).toBe(200);
}

/**
 * Not filtered on visibility: The Hyva product page heading is only visible to screen readers on desktop
 */
export function getHeading(page: Page): Locator {
    return page.locator('[data-ui-id="page-title-wrapper"]').first();
}

export {test, expect};
