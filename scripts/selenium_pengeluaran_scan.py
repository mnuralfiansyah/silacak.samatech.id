#!/usr/bin/env python3
import argparse
import os
import random
import string
import sys
import time
from dataclasses import dataclass
from typing import Optional, List

from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import TimeoutException, NoSuchElementException
from selenium.webdriver.common.keys import Keys


def _ts():
    return time.strftime('%Y%m%d-%H%M%S')


def _rand(n: int = 5) -> str:
    return ''.join(random.choices(string.ascii_uppercase + string.digits, k=n))


@dataclass
class Config:
    base_url: str
    email: str
    password: str
    count: int
    browser: str
    chrome_binary: Optional[str]
    headless: bool
    timeout: int = 30
    qty_min: int = 10
    qty_max: int = 500


def build_driver(cfg: Config):
    browser = (cfg.browser or 'chrome').lower()
    if browser == 'firefox':
        from selenium.webdriver.firefox.service import Service as FirefoxService
        from selenium.webdriver.firefox.options import Options as FirefoxOptions

        options = FirefoxOptions()
        if cfg.headless:
            options.add_argument('-headless')
        service = FirefoxService()
        driver = webdriver.Firefox(service=service, options=options)
        return driver

    from selenium.webdriver.chrome.service import Service as ChromeService
    from selenium.webdriver.chrome.options import Options as ChromeOptions
    options = ChromeOptions()
    if cfg.chrome_binary:
        options.binary_location = cfg.chrome_binary
    if cfg.headless:
        options.add_argument('--headless=new')
        options.add_argument('--disable-gpu')
    options.add_argument('--start-maximized')
    options.add_argument('--disable-search-engine-choice-screen')
    options.add_argument('--disable-smooth-scrolling')
    try:
        service = ChromeService()
        driver = webdriver.Chrome(service=service, options=options)
        return driver
    except Exception:
        from webdriver_manager.chrome import ChromeDriverManager  # type: ignore
        service = ChromeService(executable_path=ChromeDriverManager().install())
        driver = webdriver.Chrome(service=service, options=options)
        return driver


def wait_for_url_contains(driver, substr: str, timeout: int):
    WebDriverWait(driver, timeout).until(EC.url_contains(substr))


def login(driver, cfg: Config):
    driver.get(cfg.base_url.rstrip('/') + '/login')
    WebDriverWait(driver, cfg.timeout).until(EC.presence_of_element_located((By.NAME, 'email')))
    driver.find_element(By.NAME, 'email').clear()
    driver.find_element(By.NAME, 'email').send_keys(cfg.email)
    driver.find_element(By.NAME, 'password').clear()
    driver.find_element(By.NAME, 'password').send_keys(cfg.password)
    driver.find_element(By.XPATH, "//button[contains(., 'Sign In')]").click()
    try:
        wait_for_url_contains(driver, '/dashboard', cfg.timeout)
    except TimeoutException:
        wait_for_url_contains(driver, '/', cfg.timeout)


def exec_async(driver, script: str, args: list, timeout_sec: int):
    driver.set_script_timeout(timeout_sec)
    return driver.execute_async_script(script, *args)


def create_vendor(driver, cfg: Config, name: str) -> None:
    driver.get(cfg.base_url.rstrip('/') + '/master/vendors/create')
    try:
        WebDriverWait(driver, cfg.timeout).until(EC.presence_of_element_located((By.CSS_SELECTOR, '#formVendor')))
    except TimeoutException:
        return
    driver.find_element(By.CSS_SELECTOR, '#nama_vendor').send_keys(name)
    try:
        driver.find_element(By.CSS_SELECTOR, '#no_wa').send_keys('081234567890')
    except NoSuchElementException:
        pass
    driver.find_element(By.XPATH, "//button[contains(., 'Simpan Data Vendor')]").click()
    try:
        wait_for_url_contains(driver, '/master/vendors', cfg.timeout)
    except TimeoutException:
        pass


def create_customer(driver, cfg: Config, name: str) -> Optional[str]:
    driver.get(cfg.base_url.rstrip('/') + '/master/customers/create')
    try:
        WebDriverWait(driver, cfg.timeout).until(EC.presence_of_element_located((By.CSS_SELECTOR, '#formCustomer')))
    except TimeoutException:
        return None
    driver.find_element(By.CSS_SELECTOR, '#nama_customer').send_keys(name)
    try:
        driver.find_element(By.CSS_SELECTOR, '#no_wa').send_keys('089999999999')
    except NoSuchElementException:
        pass
    driver.find_element(By.XPATH, "//button[contains(., 'Simpan Data Customer')]").click()
    try:
        wait_for_url_contains(driver, '/master/customers', cfg.timeout)
    except TimeoutException:
        pass
    return name


def create_gudang(driver, cfg: Config, name: str) -> Optional[str]:
    driver.get(cfg.base_url.rstrip('/') + '/master/gudangs/create')
    try:
        WebDriverWait(driver, cfg.timeout).until(EC.presence_of_element_located((By.CSS_SELECTOR, '#formGudang')))
    except TimeoutException:
        return None
    driver.find_element(By.CSS_SELECTOR, '#nama_gudang').send_keys(name)
    try:
        driver.find_element(By.CSS_SELECTOR, '#deskripsi').send_keys('Gudang untuk pengujian Selenium')
    except NoSuchElementException:
        pass
    driver.find_element(By.XPATH, "//button[contains(., 'Simpan Data Gudang')]").click()
    try:
        wait_for_url_contains(driver, '/master/gudangs', cfg.timeout)
    except TimeoutException:
        pass
    return name

def bulk_create_siswas_via_fetch(driver, cfg: Config, prefix: str, count: int, chunk: int = 200):
    """Bulk create Siswa via authenticated fetch POSTs to /master/siswas.
    Minimal field required is nama_lengkap; other fields left null/optional.
    """
    driver.get(cfg.base_url.rstrip('/') + '/master/siswas/create')
    WebDriverWait(driver, cfg.timeout).until(
        EC.presence_of_element_located((By.CSS_SELECTOR, 'meta[name="csrf-token"]'))
    )
    total_done = 0
    start_idx = 1
    while start_idx <= count:
        end_idx = min(start_idx + chunk - 1, count)
        js = r"""
            const prefix = arguments[0];
            const startIdx = arguments[1];
            const endIdx = arguments[2];
            const done = arguments[arguments.length - 1];
            const tokenEl = document.querySelector('meta[name="csrf-token"]');
            if (!tokenEl) { done({ok:false, error:'CSRF token meta not found'}); return; }
            const token = tokenEl.getAttribute('content');

            function randDigits(n){
                const s = '0123456789'; let out='';
                for (let i=0;i<n;i++) out += s[Math.floor(Math.random()*s.length)];
                return out;
            }

            async function postOne(i){
                const nis = `${Date.now().toString().slice(-6)}${String(i).padStart(2,'0')}`;
                const nisn = randDigits(10);
                const nama = `Siswa ${prefix} ${String(i).padStart(3,'0')}`;
                const params = new URLSearchParams();
                params.set('nis', nis);
                params.set('nisn', nisn);
                params.set('nama_lengkap', nama);
                params.set('tahun_masuk', new Date().getFullYear());
                params.set('tingkat_kelas', '10');
                try {
                    await fetch('/master/siswas', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            'Accept': 'text/html,application/xhtml+xml',
                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                        },
                        body: params.toString(),
                        redirect: 'manual'
                    });
                    return true;
                } catch(e){
                    return false;
                }
            }

            (async()=>{
                let ok = 0;
                for (let i=startIdx;i<=endIdx;i++){
                    const r = await postOne(i);
                    if (r) ok++;
                }
                done({ok:true, created: ok});
            })();
        """
        res = exec_async(driver, js, [prefix, start_idx, end_idx], timeout_sec=max(120, (end_idx - start_idx + 1)))
        if not res or not res.get('ok'):
            raise RuntimeError(f"Failed to create siswas (chunk {start_idx}-{end_idx}): {res}")
        total_done += int(res.get('created', 0))
        print(f"Created {total_done}/{count} siswas...")
        start_idx = end_idx + 1
    return total_done


def bulk_create_barangs_via_fetch(driver, cfg: Config, prefix: str, count: int, chunk: int = 200):
    driver.get(cfg.base_url.rstrip('/') + '/master/barangs/create')
    WebDriverWait(driver, cfg.timeout).until(EC.presence_of_element_located((By.CSS_SELECTOR, 'meta[name="csrf-token"]')))
    total_done = 0
    start_idx = 1
    while start_idx <= count:
        end_idx = min(start_idx + chunk - 1, count)
        js = r"""
            const prefix = arguments[0];
            const startIdx = arguments[1];
            const endIdx = arguments[2];
            const done = arguments[arguments.length - 1];
            const tokenEl = document.querySelector('meta[name="csrf-token"]');
            if (!tokenEl) { done({ok:false, error:'CSRF token meta not found'}); return; }
            const token = tokenEl.getAttribute('content');

            async function postOne(i){
                const barcode = `${prefix}-${String(i).padStart(4,'0')}`;
                const kode = `KD-${prefix}-${String(i).padStart(4,'0')}`;
                const nama = `Barang ${prefix} ${String(i).padStart(4,'0')}`;
                const params = new URLSearchParams();
                params.set('barcode_barang', barcode);
                params.set('kode_barang', kode);
                params.set('nama_barang', nama);
                params.set('satuan', 'PCS');
                try {
                    await fetch('/master/barangs', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            'Accept': 'text/html,application/xhtml+xml',
                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                        },
                        body: params.toString(),
                        redirect: 'manual'
                    });
                    return true;
                } catch(e){
                    return false;
                }
            }

            (async()=>{
                let ok = 0;
                for (let i=startIdx;i<=endIdx;i++){
                    const r = await postOne(i);
                    if (r) ok++;
                }
                done({ok:true, created: ok});
            })();
        """
        res = exec_async(driver, js, [prefix, start_idx, end_idx], timeout_sec=max(120, (end_idx - start_idx + 1) // 2))
        if not res or not res.get('ok'):
            raise RuntimeError(f"Failed to create barangs (chunk {start_idx}-{end_idx}): {res}")
        total_done += int(res.get('created', 0))
        print(f"Created {total_done}/{count} barangs...")
        start_idx = end_idx + 1
    return total_done


def create_pengeluaran_by_scanning(driver, cfg: Config, customer_name: Optional[str], gudang_name: Optional[str], barcodes: Optional[List[str]] = None):
    """Create Pengeluaran by scanning barcodes one-by-one via the scan input.
    If `barcodes` is None, fetch items from `/inbound/ajax/barangs/modal` and
    build a scan plan using variant barcodes (if any) or item barcode/kode.
    Each item will be scanned multiple times with random qty between 10..500."""
    driver.get(cfg.base_url.rstrip('/') + '/outbound/pengeluaran_barangs/create')
    WebDriverWait(driver, cfg.timeout).until(EC.presence_of_element_located((By.ID, 'out-form')))

    # Select customer and gudang by text or pick first
    js_select = r"""
        const assignByText = (sel, text) => {
            const el = document.querySelector(sel);
            if (!el) return null;
            const opts = Array.from(el.options);
            const found = opts.find(o => (o.textContent||'').trim() === text.trim());
            if (found) { el.value = found.value; if (window.$) window.$(el).val(found.value).trigger('change'); return found.value; }
            return null;
        };
        return [arguments[0] ? assignByText('#customer_id', arguments[0]) : null,
                arguments[1] ? assignByText('#gudang_id', arguments[1]) : null];
    """
    ret = driver.execute_script(js_select, customer_name, gudang_name)
    time.sleep(1)

    js_pick_first = r"""
        const selectFirst = (sel) => {
            const el = document.querySelector(sel);
            if (!el) return null;
            const opts = Array.from(el.options).filter(o => (o.value||'').trim() !== '');
            if (opts.length === 0) return null;
            const first = opts[0];
            el.value = first.value;
            if (window.$) window.$(el).val(first.value).trigger('change');
            return [first.value, (first.textContent||'').trim()];
        };
        const cust = arguments[0] ? null : selectFirst('#customer_id');
        const gud  = arguments[1] ? null : selectFirst('#gudang_id');
        return { customer: cust, gudang: gud };
    """
    fb = driver.execute_script(js_pick_first, customer_name, gudang_name)
    if customer_name:
        if not ret or not ret[0]:
            raise RuntimeError('Failed to select the specified customer by name.')
    else:
        if not fb or not fb.get('customer'):
            raise RuntimeError('Failed to select any customer. Ensure at least one exists.')
    if gudang_name:
        if not ret or not ret[1]:
            raise RuntimeError('Failed to select the specified gudang by name.')
    else:
        if not fb or not fb.get('gudang'):
            raise RuntimeError('Failed to select any gudang. Ensure at least one exists.')

    # Prepare scan plan
    plan: List[tuple[str, int]] = []
    if barcodes is None:
        # Fetch items from modal endpoint using the authenticated browser context
        print('Fetching items from /inbound/ajax/barangs/modal to build scan plan...')
        per_page = 100
        page = 1
        fetched = 0
        target = max(1, cfg.count)
        while fetched < target:
            js = r"""
                const q = '';
                const page = arguments[0];
                const perPage = arguments[1];
                const done = arguments[arguments.length - 1];
                fetch(`/inbound/ajax/barangs/modal?q=${encodeURIComponent(q)}&per_page=${perPage}&page=${page}`, { headers: { 'Accept':'application/json' } })
                  .then(r=>r.json())
                  .then(js=>done({ok:true, data: js}))
                  .catch(e=>done({ok:false, error: String(e)}));
            """
            res = exec_async(driver, js, [page, per_page], timeout_sec=30)
            if not res or not res.get('ok'):
                raise RuntimeError(f"Failed to fetch items for scanning: {res}")
            data = res['data']
            rows = data.get('data', [])
            if not rows:
                break
            for row in rows:
                # Prefer scanning variant barcode if available, else use barcode_barang, fallback to kode_barang
                scan_code = None
                varians = row.get('varians') or []
                if isinstance(varians, list) and len(varians) > 0:
                    # Use first variant barcode
                    v = varians[0]
                    scan_code = (v.get('barcode_varian') or '').strip() or None
                if not scan_code:
                    scan_code = (row.get('barcode_barang') or '').strip() or None
                if not scan_code:
                    scan_code = (row.get('kode_barang') or '').strip() or None
                if not scan_code:
                    continue
                qty = random.randint(cfg.qty_min, cfg.qty_max)
                plan.append((scan_code, qty))
                fetched += 1
                if fetched >= target:
                    break
            total = int(data.get('total', 0))
            curr = int(data.get('current_page', page))
            per = int(data.get('per_page', per_page))
            if curr * per >= total:
                break
            page += 1
        print(f'Prepared scan plan for {len(plan)} items (10..500 each).')
    else:
        # If provided explicitly, scan each code once
        plan = [(c, 1) for c in barcodes]

    # Execute scan plan in randomized order
    scan_input = WebDriverWait(driver, cfg.timeout).until(EC.presence_of_element_located((By.ID, 'scan-barcode')))
    # Build expanded randomized sequence: e.g., A x2, B x3, C x4 -> shuffled sequence of 9 scans
    sequence: List[str] = []
    for code, qty in plan:
        if qty <= 0:
            continue
        # Extend with multiple references to the same string (memory efficient)
        sequence.extend([code] * qty)
    random.shuffle(sequence)

    total_scans = len(sequence)
    scanned = 0

    def get_total_qty():
        try:
            txt = driver.find_element(By.CSS_SELECTOR, '#total-qty').text.strip()
            return int(txt) if txt.isdigit() else 0
        except Exception:
            return 0

    for code in sequence:
        prev = get_total_qty()
        scan_input.clear()
        scan_input.send_keys(code)
        scan_input.send_keys(Keys.ENTER)
        try:
            WebDriverWait(driver, max(10, cfg.timeout)).until(lambda d: get_total_qty() >= prev + 1)
        except TimeoutException:
            time.sleep(0.2)
        scanned += 1
        if scanned % 100 == 0:
            print(f"Scanned {scanned}/{total_scans}... last code={code}")

    # Submit the form
    try:
        driver.find_element(By.XPATH, "//button[contains(., 'Simpan')]").click()
    except NoSuchElementException:
        driver.find_element(By.CSS_SELECTOR, 'form#out-form').submit()
    wait_for_url_contains(driver, '/outbound/pengeluaran_barangs', max(cfg.timeout, 30))


def main():
    parser = argparse.ArgumentParser(description='Selenium E2E Scan: Pengeluaran by scanning barcodes one-by-one')
    parser.add_argument('--base-url', default=os.environ.get('BASE_URL', 'http://localhost:8000'))
    parser.add_argument('--email', default=os.environ.get('EMAIL'), required=False)
    parser.add_argument('--password', default=os.environ.get('PASSWORD'), required=False)
    parser.add_argument('--count', type=int, default=int(os.environ.get('COUNT', '100')))
    parser.add_argument('--browser', default=os.environ.get('BROWSER', 'chrome'), choices=['chrome', 'firefox'])
    parser.add_argument('--chrome-binary', default=os.environ.get('CHROME_BINARY', None))
    parser.add_argument('--headless', action='store_true', help='Run headless')
    parser.add_argument('--qty-min', type=int, default=int(os.environ.get('QTY_MIN', '10')))
    parser.add_argument('--qty-max', type=int, default=int(os.environ.get('QTY_MAX', '500')))
    parser.add_argument('--customer-name', default=os.environ.get('CUSTOMER_NAME'))
    parser.add_argument('--gudang-name', default=os.environ.get('GUDANG_NAME'))

    args = parser.parse_args()
    if not args.email or not args.password:
        print('Please provide --email and --password (user must have create permissions).')
        sys.exit(2)

    cfg = Config(
        base_url=args.base_url,
        email=args.email,
        password=args.password,
        count=args.count,
        browser=args.browser,
        chrome_binary=args.chrome_binary,
        headless=args.headless,
        qty_min=args.qty_min,
        qty_max=args.qty_max,
    )

    print(f"Starting browser: {cfg.browser}")
    driver = build_driver(cfg)
    driver.implicitly_wait(3)

    try:
        login(driver, cfg)
        print('Logged in.')

        # Directly scan existing items from modal endpoint into Pengeluaran
        print(f"Preparing scan plan from /inbound/ajax/barangs/modal (count={cfg.count}, qty {cfg.qty_min}..{cfg.qty_max})...")
        create_pengeluaran_by_scanning(driver, cfg, args.customer_name, args.gudang_name, barcodes=None)
        print('Pengeluaran created successfully via scanning.')

    finally:
        try:
            driver.quit()
        except Exception:
            pass


if __name__ == '__main__':
    main()
