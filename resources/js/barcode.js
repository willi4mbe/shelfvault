/** True for an EAN-8, UPC-A, EAN-13 or ITF-14 number whose last digit matches the others. */
export function isValidBarcode(value) {
    const code = String(value ?? '');

    if (! /^(\d{8}|\d{12}|\d{13}|\d{14})$/.test(code)) {
        return false;
    }

    const sum = [...code.slice(0, -1)].reverse().reduce((total, digit, index) => total + Number(digit) * (index % 2 === 0 ? 3 : 1), 0);

    return (10 - (sum % 10)) % 10 === Number(code.at(-1));
}
