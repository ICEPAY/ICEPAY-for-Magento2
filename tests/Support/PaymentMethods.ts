const SKIPPED_METHODS_VARIABLE = 'ICEPAY_SKIP_METHODS';

const METHOD_CODE_PREFIX = 'icepay_';

export const COVERED_METHOD_CODES = [
  'icepay_bancontact',
  'icepay_creditcard',
  'icepay_eps',
  'icepay_ideal',
  'icepay_onlineueberweisen',
  'icepay_paypal',
  'icepay_sofort',
];

type MagentoPaymentMethod = {
  code: string;
  title: string;
};

export async function fetchAvailableMethodCodes(baseUrl: string): Promise<string[]> {
  const cartId = await createGuestCart(baseUrl);

  const methods = await readJson<MagentoPaymentMethod[]>(
    restUrl(baseUrl, `guest-carts/${cartId}/payment-methods`),
    'GET'
  );

  return methods.map((method) => method.code).filter((code) => code.startsWith(METHOD_CODE_PREFIX));
}

export function isMethodSkipped(methodCode: string): boolean {
  return skippedMethodCodes().includes(methodCode);
}

export function missingMethodCodes(methodCodes: string[]): string[] {
  return COVERED_METHOD_CODES.filter(
    (methodCode) => !isMethodSkipped(methodCode) && !methodCodes.includes(methodCode)
  );
}

export function uncoveredMethodCodes(methodCodes: string[]): string[] {
  return methodCodes.filter((methodCode) => !COVERED_METHOD_CODES.includes(methodCode));
}

export function skippedMethodCodes(): string[] {
  return (process.env[SKIPPED_METHODS_VARIABLE] ?? '')
    .split(',')
    .map((methodCode) => methodCode.trim())
    .filter((methodCode) => methodCode !== '');
}

async function createGuestCart(baseUrl: string): Promise<string> {
  return readJson<string>(restUrl(baseUrl, 'guest-carts'), 'POST');
}

async function readJson<ResponseType>(url: string, method: string): Promise<ResponseType> {
  const response = await fetch(url, {
    method,
    headers: { 'Content-Type': 'application/json' },
  });

  if (!response.ok) {
    throw new Error(`Magento answered ${response.status} ${response.statusText} for ${url}`);
  }

  return (await response.json()) as ResponseType;
}

function restUrl(baseUrl: string, path: string): string {
  const root = baseUrl.endsWith('/') ? baseUrl : `${baseUrl}/`;

  return new URL(`rest/V1/${path}`, root).toString();
}
