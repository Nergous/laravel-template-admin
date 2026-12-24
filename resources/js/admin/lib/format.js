/** Human-readable values shown by scripts. */

export function formatBytes(bytes) {
    if (!bytes) return "0 Б";
    const units = ["Б", "КБ", "МБ", "ГБ", "ТБ"];
    const power = Math.min(
        Math.floor(Math.log(bytes) / Math.log(1024)),
        units.length - 1,
    );
    const value = bytes / 1024 ** power;
    return `${value.toLocaleString("ru-RU", { maximumFractionDigits: 1 })} ${units[power]}`;
}

/** pluralize(5, "файл", "файла", "файлов") → "файлов" */
export function pluralize(count, one, few, many) {
    const tens = count % 100;
    const ones = count % 10;
    if (tens >= 11 && tens <= 14) return many;
    if (ones === 1) return one;
    if (ones >= 2 && ones <= 4) return few;
    return many;
}
