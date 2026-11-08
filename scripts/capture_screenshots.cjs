const puppeteer = require("puppeteer-core");
const fs = require("fs");
const path = require("path");

const BASE_URL = "http://127.0.0.1:8000/kageo";
const CHROME_PATH = "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome";
const OUTPUT_DIR = path.join(__dirname, "../docs/panduan/images");

if (!fs.existsSync(OUTPUT_DIR)) {
    fs.mkdirSync(OUTPUT_DIR, { recursive: true });
}

async function captureIsolated(browser, email, actions) {
    const context = await browser.createBrowserContext();
    const page = await context.newPage();
    await page.setViewport({ width: 1440, height: 900, deviceScaleFactor: 1.5 });

    try {
        if (email) {
            console.log(`[LOGIN] Logging in as ${email}...`);
            await page.goto(`${BASE_URL}/admin/login`, { waitUntil: "networkidle2" });
            await new Promise(r => setTimeout(r, 600));
            
            await page.type('input[type="email"]', email);
            await page.type('input[type="password"]', "password");
            await new Promise(r => setTimeout(r, 400));
            await page.keyboard.press("Enter");
            
            await page.waitForFunction(
                () => !window.location.pathname.endsWith('/admin/login'),
                { timeout: 9000 }
            ).catch(() => {});
            
            console.log(`[LOGIN SUCCESS] ${email} -> ${page.url()}`);
            await new Promise(r => setTimeout(r, 1000));
        }

        await actions(page);
    } catch (err) {
        console.error(`Error for ${email || 'guest'}:`, err);
    } finally {
        await context.close();
    }
}

async function snap(page, filename, waitMs = 1500) {
    await new Promise(r => setTimeout(r, waitMs));
    const filePath = path.join(OUTPUT_DIR, filename);
    await page.screenshot({ path: filePath });
    console.log(`  -> Saved: ${filename}`);
}

(async () => {
    const browser = await puppeteer.launch({
        executablePath: CHROME_PATH,
        args: [
            "--no-sandbox",
            "--disable-setuid-sandbox",
            "--headless=new",
            "--window-size=1440,900"
        ]
    });

    console.log("=== STARTING CAPTURE WORKFLOW ===");

    // 1. PUBLIC FRONTEND
    await captureIsolated(browser, null, async (page) => {
        console.log("Capturing Public Frontend...");
        await page.goto(`${BASE_URL}/`, { waitUntil: "networkidle2" });
        await snap(page, "01_frontend_home.png", 2000);

        await page.goto(`${BASE_URL}/koleksi`, { waitUntil: "networkidle2" });
        await snap(page, "02_frontend_koleksi.png", 2000);

        const firstCard = await page.$('a[href*="/koleksi/"]');
        if (firstCard) {
            await firstCard.click();
            await page.waitForNavigation({ waitUntil: "networkidle2" }).catch(() => {});
            await snap(page, "03_frontend_koleksi_detail.png", 2000);
        }

        await page.goto(`${BASE_URL}/cart`, { waitUntil: "networkidle2" });
        await snap(page, "04_frontend_cart.png", 1500);

        await page.goto(`${BASE_URL}/login`, { waitUntil: "networkidle2" });
        await snap(page, "05_frontend_login.png", 1500);

        await page.goto(`${BASE_URL}/admin/login`, { waitUntil: "networkidle2" });
        await snap(page, "06_admin_login.png", 1500);
    });

    // 2. ADMINISTRATOR
    await captureIsolated(browser, "admin@kageo.id", async (page) => {
        console.log("Capturing Administrator...");
        await page.goto(`${BASE_URL}/admin`, { waitUntil: "networkidle2" });
        await snap(page, "07_admin_dashboard.png", 2000);

        await page.goto(`${BASE_URL}/admin/data-koleksi`, { waitUntil: "networkidle2" });
        await snap(page, "08_admin_data_koleksi.png", 2000);

        await page.goto(`${BASE_URL}/admin/kelompok-koleksis`, { waitUntil: "networkidle2" });
        await snap(page, "09_admin_kelompok_koleksi.png", 1500);

        await page.goto(`${BASE_URL}/admin/data-jenis-koleksi`, { waitUntil: "networkidle2" });
        await snap(page, "10_admin_jenis_koleksi.png", 1500);

        await page.goto(`${BASE_URL}/admin/lihat-data-storage`, { waitUntil: "networkidle2" });
        await snap(page, "11_admin_storage_denah.png", 2000);

        await page.goto(`${BASE_URL}/admin/data-storages`, { waitUntil: "networkidle2" });
        await snap(page, "12_admin_data_storage.png", 1500);

        await page.goto(`${BASE_URL}/admin/data-lantai`, { waitUntil: "networkidle2" });
        await snap(page, "13_admin_data_lantai.png", 1500);

        await page.goto(`${BASE_URL}/admin/data-peminjaman`, { waitUntil: "networkidle2" });
        await snap(page, "14_admin_peminjaman.png", 1500);

        await page.goto(`${BASE_URL}/admin/data-pengembalian`, { waitUntil: "networkidle2" });
        await snap(page, "15_admin_pengembalian.png", 1500);

        await page.goto(`${BASE_URL}/admin/data-users`, { waitUntil: "networkidle2" });
        await snap(page, "16_admin_users.png", 1500);

        await page.goto(`${BASE_URL}/admin/shield/roles`, { waitUntil: "networkidle2" });
        await snap(page, "17_admin_roles.png", 1500);
    });

    // 3. PETUGAS DATA ENTRY
    await captureIsolated(browser, "dataentry@kageo.id", async (page) => {
        console.log("Capturing Petugas Data Entry...");
        await page.goto(`${BASE_URL}/admin/data-koleksi`, { waitUntil: "networkidle2" });
        await snap(page, "18_dataentry_antrian.png", 2000);

        await page.goto(`${BASE_URL}/admin/data-koleksi/create`, { waitUntil: "networkidle2" });
        await snap(page, "19_dataentry_wizard_step1.png", 2000);

        // Click next step button if present
        const nextButtons = await page.$$('button');
        for (let b of nextButtons) {
            const txt = await page.evaluate(el => el.innerText, b);
            if (txt && (txt.includes('Next') || txt.includes('Selanjutnya'))) {
                await b.click().catch(() => {});
                await new Promise(r => setTimeout(r, 1500));
                await snap(page, "20_dataentry_wizard_step2.png", 1000);
                break;
            }
        }
    });

    // 4. KURATOR
    await captureIsolated(browser, "kurator@kageo.id", async (page) => {
        console.log("Capturing Kurator...");
        await page.goto(`${BASE_URL}/admin/data-koleksi`, { waitUntil: "networkidle2" });
        await snap(page, "21_kurator_antrian.png", 2000);

        const editLink = await page.$('a[href*="/edit"], a[href*="/admin/data-koleksi/"]');
        if (editLink) {
            await editLink.click();
            await page.waitForNavigation({ waitUntil: "networkidle2" }).catch(() => {});
            await snap(page, "22_kurator_detail.png", 2000);
        }
    });

    // 5. VERIFIKATOR
    await captureIsolated(browser, "verif.batuan@kageo.id", async (page) => {
        console.log("Capturing Verifikator...");
        await page.goto(`${BASE_URL}/admin/data-koleksi`, { waitUntil: "networkidle2" });
        await snap(page, "23_verifikator_antrian.png", 2000);

        const viewLink = await page.$('a[href*="/edit"], a[href*="/admin/data-koleksi/"]');
        if (viewLink) {
            await viewLink.click();
            await page.waitForNavigation({ waitUntil: "networkidle2" }).catch(() => {});
            await snap(page, "24_verifikator_detail.png", 2000);
        }
    });

    // 6. REGISTRAR
    await captureIsolated(browser, "registrar@kageo.id", async (page) => {
        console.log("Capturing Registrar...");
        await page.goto(`${BASE_URL}/admin/data-koleksi`, { waitUntil: "networkidle2" });
        await snap(page, "25_registrar_antrian.png", 2000);

        const viewLink = await page.$('a[href*="/edit"], a[href*="/admin/data-koleksi/"]');
        if (viewLink) {
            await viewLink.click();
            await page.waitForNavigation({ waitUntil: "networkidle2" }).catch(() => {});
            await snap(page, "26_registrar_detail.png", 2000);
        }
    });

    // 7. ADMIN BMN
    await captureIsolated(browser, "adminbmn@kageo.id", async (page) => {
        console.log("Capturing Admin BMN...");
        await page.goto(`${BASE_URL}/admin/penetapan-nup-bmn`, { waitUntil: "networkidle2" });
        await snap(page, "27_adminbmn_penetapan.png", 2000);
    });

    // 8. MANAJEMEN
    await captureIsolated(browser, "manajemen@kageo.id", async (page) => {
        console.log("Capturing Manajemen...");
        await page.goto(`${BASE_URL}/admin/laporan-koleksi`, { waitUntil: "networkidle2" });
        await snap(page, "28_manajemen_laporan_atas.png", 2500);

        await page.evaluate(() => window.scrollBy(0, 600));
        await snap(page, "29_manajemen_laporan_grafik.png", 2000);
    });

    // 9. AUDITOR
    await captureIsolated(browser, "auditor@kageo.id", async (page) => {
        console.log("Capturing Auditor...");
        await page.goto(`${BASE_URL}/admin/activitylogs`, { waitUntil: "networkidle2" });
        await snap(page, "30_auditor_activity_log.png", 2500);
    });

    await browser.close();
    console.log("=== COMPLETED ALL SCREENSHOTS ===");
})();
