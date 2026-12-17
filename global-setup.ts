import type { FullConfig } from '@playwright/test';
import {
  fetchAvailableMethodCodes,
  missingMethodCodes,
  skippedMethodCodes,
  uncoveredMethodCodes,
} from './tests/Support/PaymentMethods';

export default async function globalSetup(config: FullConfig): Promise<void> {
  const baseUrl = config.projects[0]?.use?.baseURL;

  if (baseUrl === undefined) {
    throw new Error('No baseURL is configured, set BASE_URL before running the tests');
  }

  const methodCodes = await fetchAvailableMethodCodes(baseUrl);

  console.log(`Icepay methods available on ${baseUrl}: ${methodCodes.join(', ')}`);
  console.log(`Icepay methods skipped through ICEPAY_SKIP_METHODS: ${skippedMethodCodes().join(', ') || 'none'}`);

  const missing = missingMethodCodes(methodCodes);

  if (missing.length > 0) {
    throw new Error(
      `${baseUrl} does not offer ${missing.join(', ')}. Either the module hides a method it should offer, ` +
        'or the merchant has not enabled it at Icepay; in that case add it to ICEPAY_SKIP_METHODS.'
    );
  }

  const uncovered = uncoveredMethodCodes(methodCodes);

  if (uncovered.length > 0) {
    console.log(`Icepay methods available without test coverage: ${uncovered.join(', ')}`);
  }
}
