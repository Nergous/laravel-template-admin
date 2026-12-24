import { expect, test } from "@playwright/test";
import { readdirSync } from "node:fs";

// Navigation and list patterns shared by the admin pages.

test("breadcrumbs show the path and lead back to the list", async ({
    page,
}) => {
    await page.goto("/admin/users/create");
    const crumbs = page.getByRole("navigation", { name: "Хлебные крошки" });
    await expect(crumbs).toBeVisible();
    await expect(crumbs.locator("[aria-current=page]")).toHaveText(
        "Новый пользователь",
    );
    await crumbs.getByRole("link", { name: "Пользователи" }).click();
    await expect(page).toHaveURL(/\/admin\/users$/);
});

test("filters apply at once and reset", async ({ page }) => {
    await page.goto("/admin/users");
    await page.locator('select[name="status"]').selectOption("active");
    await expect(page).toHaveURL(/status=active/);

    await page.getByRole("link", { name: "Сбросить" }).click();
    await expect(page).toHaveURL(/\/admin\/users$/);
});

test("the settings tab lives in the address", async ({ page }) => {
    await page.goto("/admin/settings");
    await page.getByRole("tab", { name: "SEO" }).click();
    await expect(page).toHaveURL(/\/admin\/settings\?tab=seo$/);

    await page.reload();
    await expect(page.getByRole("tab", { name: "SEO" })).toHaveAttribute(
        "aria-selected",
        "true",
    );

    await page.goto("/admin/settings?tab=security");
    await expect(
        page.getByRole("tab", { name: "Безопасность" }),
    ).toHaveAttribute("aria-selected", "true");

    await page.getByRole("tab", { name: "Общие" }).click();
    await expect(page).toHaveURL(/\/admin\/settings$/);
});

test("the save bar follows unsaved changes", async ({ page }) => {
    await page.goto("/admin/settings");
    await expect(page.getByText("Изменений нет")).toBeVisible();

    await page.getByLabel("Название приложения").fill("Admin e2e");
    await expect(page.getByText("Есть несохранённые изменения")).toBeVisible();

    await page.getByRole("button", { name: "Отменить изменения" }).click();
    await expect(page.getByText("Изменений нет")).toBeVisible();
});

test("the accent color previews, cancels and saves", async ({ page }) => {
    await page.goto("/admin/settings?tab=appearance");
    const html = page.locator("html");
    const colors = page.getByRole("radiogroup", { name: "Акцентный цвет" });
    const save = page.getByRole("button", { name: "Сохранить", exact: true });
    await expect(html).toHaveAttribute("data-accent", "blue");
    const accent = () =>
        page.evaluate(() =>
            getComputedStyle(document.documentElement)
                .getPropertyValue("--accent")
                .trim(),
        );

    // Arrow keys move the choice; the admin recolors before saving.
    await colors.getByRole("radio", { name: "Синий" }).focus();
    await page.keyboard.press("ArrowRight");
    await expect(colors.getByRole("radio", { name: "Индиго" })).toBeChecked();
    await expect(html).toHaveAttribute("data-accent", "indigo");
    expect(await accent()).toBe("#4f46e5");

    await page.getByRole("button", { name: "Отменить изменения" }).click();
    await expect(html).toHaveAttribute("data-accent", "blue");

    await colors.getByText("Зелёный").click();
    await save.click();
    await expect(page.getByText("Настройки сохранены")).toBeVisible();
    await page.goto("/admin");
    await expect(html).toHaveAttribute("data-accent", "green");
    expect(await accent()).toBe("#15803d");

    // Back to the default, so the other tests see the usual colors.
    await page.goto("/admin/settings?tab=appearance");
    await colors.getByText("Синий").click();
    await save.click();
    await expect(page.getByText("Настройки сохранены")).toBeVisible();
});

test("a file is uploaded into a new folder and described", async ({ page }) => {
    await page.goto("/admin/media");
    await page.getByRole("button", { name: "Новая папка" }).click();
    await page.locator("#new-folder-name").fill("E2E");
    await page.getByRole("button", { name: "Создать", exact: true }).click();
    await page.getByRole("link", { name: /E2E/ }).first().click();
    await expect(page).toHaveURL(/folder=E2E/);

    // A 1×1 PNG.
    await page.locator("[data-upload-input]").setInputFiles({
        name: "dot.png",
        mimeType: "image/png",
        buffer: Buffer.from(
            "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==",
            "base64",
        ),
    });
    await expect(page.getByText("Загружено файлов: 1")).toBeVisible();
    // The file must land in the storage folder of the run, not the real one.
    expect(
        readdirSync("storage/framework/testing/e2e/storage/app/public/media"),
    ).not.toEqual([]);

    await page
        .getByRole("button", { name: /^Сведения о файле/ })
        .first()
        .click();
    const drawer = page.locator("#media-drawer");
    await expect(drawer).toBeVisible();
    await drawer.getByLabel("Альтернативный текст").fill("Точка");
    await drawer.getByRole("button", { name: "Сохранить" }).click();
    // The drawer reopens after the reload with the saved value.
    await expect(drawer.getByLabel("Альтернативный текст")).toHaveValue(
        "Точка",
    );
});

test("the dashboard offers the main actions", async ({ page }) => {
    await page.goto("/admin");
    await expect(
        page.getByRole("link", { name: "Создать пользователя" }),
    ).toHaveAttribute("href", /\/admin\/users\/create$/);
    await expect(
        page.getByRole("link", { name: "Загрузить файлы" }),
    ).toBeVisible();
});

test("the command palette lists sections and finds records", async ({
    page,
}) => {
    await page.goto("/admin");
    await page.keyboard.press("Control+KeyK");
    const palette = page.getByRole("dialog", { name: "Глобальный поиск" });
    await expect(
        palette.getByRole("option", { name: /Создать пользователя/ }),
    ).toBeVisible();

    await palette.getByRole("textbox").fill("настро");
    await page.keyboard.press("Enter");
    await expect(page).toHaveURL(/\/admin\/settings$/);
});

test("a choice made in the delete dialog does not carry over", async ({
    page,
}) => {
    await page.goto("/admin/users?search=operator");
    const open = page.getByRole("button", { name: /^Удалить/ }).first();
    const forever = page.locator("#delete-user-modal input[type=checkbox]");
    await open.click();
    await forever.check();
    await page
        .locator("#delete-user-modal")
        .getByRole("button", { name: "Отмена" })
        .click();
    await open.click();
    await expect(forever).not.toBeChecked();

    // The record page leads back to the filtered list.
    await page.goto("/admin/users?search=operator");
    await page
        .getByRole("link", { name: /^(Открыть|Просмотр)/ })
        .first()
        .click();
    await page
        .getByRole("navigation", { name: "Хлебные крошки" })
        .getByRole("link", { name: "Пользователи" })
        .click();
    await expect(page).toHaveURL(/\/admin\/users\?search=operator$/);
});

test.describe("on a phone", () => {
    test.use({ viewport: { width: 390, height: 844 } });

    test("table rows become labelled cards without sideways scrolling", async ({
        page,
    }) => {
        await page.goto("/admin/users");
        await expect(
            page.locator("table.table tbody tr td[data-label]").first(),
        ).toBeVisible();
        const overflow = await page.evaluate(
            () =>
                document.documentElement.scrollWidth -
                document.documentElement.clientWidth,
        );
        expect(overflow).toBeLessThanOrEqual(0);
    });
});
