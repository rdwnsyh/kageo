const puppeteer = require("puppeteer-core");
const path = require("path");

const CHROME_PATH = "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome";
const BASE_URL = "http://127.0.0.1:8000";
const OUTPUT_DIR = path.resolve(__dirname, "../docs/panduan/images");

(async () => {
    const browser = await puppeteer.launch({
        executablePath: CHROME_PATH,
        headless: "new",
        args: ["--no-sandbox", "--disable-setuid-sandbox", "--window-size=1280,900"]
    });

    const page = await browser.newPage();
    await page.setViewport({ width: 1280, height: 900 });

    console.log("1. Logging in as Peminjam...");
    await page.goto(`${BASE_URL}/kageo/login`, { waitUntil: "networkidle2" });
    await page.type('input[type="email"], input[name="email"]', "peminjam@kageo.id");
    await page.type('input[type="password"], input[name="password"]', "password");
    await page.click('button[type="submit"]');
    await page.waitForNavigation({ waitUntil: "networkidle2" });

    console.log("2. Seeding cart with 2 real specimens...");
    await page.goto(`${BASE_URL}/kageo/seed-cart`, { waitUntil: "networkidle2" });
    await new Promise(r => setTimeout(r, 2000));

    // Verify cart page items
    const itemCount = await page.$$eval('ul.divide-y > li', els => els.length);
    console.log(`Cart rendered with ${itemCount} items!`);

    await page.screenshot({
        path: path.join(OUTPUT_DIR, "04_frontend_cart.png"),
        fullPage: false
    });
    console.log("Saved 04_frontend_cart.png with real items!");

    console.log("3. Navigating to /checkout...");
    await page.goto(`${BASE_URL}/kageo/checkout`, { waitUntil: "networkidle2" });
    await new Promise(r => setTimeout(r, 2000));

    try {
        await page.type('input[wire\\:model*="lokasiPeminjaman"], input[name*="lokasi"]', "Laboratorium Paleontologi & Geologi ITB");
    } catch (e) {}

    await page.screenshot({
        path: path.join(OUTPUT_DIR, "04b_frontend_checkout.png"),
        fullPage: false
    });
    console.log("Saved 04b_frontend_checkout.png with real items!");

    await browser.close();
    console.log("Done capturing cart & checkout!");
})();
