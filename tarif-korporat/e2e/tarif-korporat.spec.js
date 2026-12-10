const { test, expect } = require("@playwright/test");

const BASE_URL = process.env.SIMGOS_URL || "http://localhost/apps/SIMpel/";
const USERNAME = process.env.SIMGOS_USER || "admin";
const PASSWORD = process.env.SIMGOS_PASS || "admin";

test.describe("Simulasi Plugin Grup Tarif Perusahaan (tarif-korporat)", () => {
  test("Alur lengkap Master Grup Tarif, PKS, Tindakan, Invoice & Laporan", async ({ page }) => {
    // 1. Buka SIMGoS2 & Login
    await page.goto(BASE_URL, { waitUntil: "networkidle" });

    const userInput = page.locator('input[name="LOGIN"], input[placeholder*="Pengguna"], input[type="text"]').first();
    const passInput = page.locator('input[name="PASSWORD"], input[type="password"]').first();
    if (await userInput.isVisible({ timeout: 5000 }).catch(() => false)) {
      await userInput.fill(USERNAME);
      await passInput.fill(PASSWORD);
      await page.getByRole("button", { name: /login|masuk/i }).click();
      await page.waitForLoadState("networkidle");
    }

    // 2. Buka Menu Plugin GRUP TARIF PERUSAHAAN
    await page.getByText("GRUP TARIF PERUSAHAAN", { exact: false }).first().click();
    await expect(page.getByText("Master Grup Tarif & PKS")).toBeVisible({ timeout: 15000 });

    // 3. Tambah Grup Tarif Baru
    const kodeGrup = "KRP-" + Date.now().toString().slice(-4);
    await page.getByRole("button", { name: "Tambah Grup Tarif" }).click();
    await page.locator('input[name="KODE"]').fill(kodeGrup);
    await page.locator('input[name="NAMA"]').fill("Grup Korporat Simulasi " + kodeGrup);
    await page.locator('input[name="BIAYA_ADMIN_PERSEN"]').fill("2.5");
    await page.getByRole("button", { name: "Simpan" }).click();
    await expect(page.getByText(kodeGrup)).toBeVisible({ timeout: 10000 });

    // 4. Tambah Aturan Kategori (Diskon Tindakan 10%)
    await page.getByText("Aturan Diskon, Margin & Plafon Kategori").click();
    await page.getByRole("button", { name: "Tambah Aturan Kategori" }).click();
    await page.locator('.x-window input[name="GRUP_TARIF_ID"]').click();
    await page.getByText("Grup Korporat Simulasi " + kodeGrup).last().click();
    await page.locator('.x-window input[name="NILAI"]').fill("10");
    await page.locator('.x-window input[name="KETERANGAN"]').fill("Diskon standar PKS simulasi");
    await page.getByRole("button", { name: "Simpan Aturan" }).click();

    // 5. Buka Tab Master Tindakan & Approval
    await page.getByText("Master Tindakan & Approval").click();
    await expect(page.getByRole("button", { name: "Mapping Tindakan Khusus" })).toBeVisible();

    // 6. Buka Tab Invoice, Berkas GL & Pelunasan
    await page.getByText("Invoice, Berkas GL & Pelunasan").click();
    await expect(page.getByText("Tagihan Pasien Perusahaan Belum Di-Invoice")).toBeVisible();
    await expect(page.getByText("Daftar Invoice & Piutang Perusahaan")).toBeVisible();

    // 7. Buka Tab Laporan & Export
    await page.getByText("Laporan & Export").click();
    await page.getByRole("button", { name: "Muat Data" }).first().click();
    await expect(page.getByText("Aging Piutang Perusahaan")).toBeVisible();
  });
});
