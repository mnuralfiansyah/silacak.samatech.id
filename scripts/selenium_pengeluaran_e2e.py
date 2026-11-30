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
    qty_min: int
    qty_max: int
    browser: str
    chrome_binary: Optional[str]
    headless: bool
    timeout: int = 30
    debug: bool = False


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

    # Default: Chrome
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
    options.add_argument('--no-sandbox')
    options.add_argument('--disable-dev-shm-usage')
    
    # Disable images for faster loading (optional)
    # prefs = {"profile.managed_default_content_settings.images": 2}
    # options.add_experimental_option("prefs", prefs)

    service = None
    try:
        service = ChromeService()
        driver = webdriver.Chrome(service=service, options=options)
        return driver
    except Exception:
        try:
            from webdriver_manager.chrome import ChromeDriverManager
            service = ChromeService(executable_path=ChromeDriverManager().install())
            driver = webdriver.Chrome(service=service, options=options)
            return driver
        except Exception as e:
            raise RuntimeError(f"Failed to start ChromeDriver. Install chromedriver in PATH or `pip install webdriver-manager`. Error: {e}")


def wait_for_page_load(driver, timeout: int = 30):
    """Wait for page to be fully loaded including jQuery and document ready state"""
    try:
        # Wait for document ready state
        WebDriverWait(driver, timeout).until(
            lambda d: d.execute_script('return document.readyState') == 'complete'
        )
        
        # Wait for jQuery to be loaded and no active ajax requests
        WebDriverWait(driver, timeout).until(
            lambda d: d.execute_script('return typeof jQuery != "undefined"') == True
        )
        
        # Wait for no jQuery ajax requests
        WebDriverWait(driver, timeout).until(
            lambda d: d.execute_script('return jQuery.active == 0') == True
        )
        
        # Additional wait for any pending animations
        time.sleep(0.5)
        
    except TimeoutException:
        # If jQuery not available or timeout, just wait for document ready
        WebDriverWait(driver, timeout).until(
            lambda d: d.execute_script('return document.readyState') == 'complete'
        )
        time.sleep(1)
    except Exception:
        # Fallback: just wait a bit
        time.sleep(2)


def wait_for_images_loaded(driver, timeout: int = 30):
    """Wait for all images to be loaded"""
    try:
        WebDriverWait(driver, timeout).until(
            lambda d: d.execute_script("""
                const images = Array.from(document.images);
                return images.every(img => img.complete && img.naturalHeight !== 0);
            """)
        )
    except TimeoutException:
        # Some images might not load, continue anyway
        pass


def wait_for_ajax_complete(driver, timeout: int = 10):
    """Wait for all AJAX requests to complete"""
    try:
        WebDriverWait(driver, timeout).until(
            lambda d: d.execute_script('return typeof jQuery != "undefined" && jQuery.active == 0') == True
        )
    except:
        pass


def wait_fully_loaded(driver, cfg: Config, wait_images: bool = False):
    """Complete page load wait - combines all wait strategies"""
    if cfg.debug:
        print(f"  → Waiting for page to load completely...")
    
    # 1. Wait for document ready
    wait_for_page_load(driver, cfg.timeout)
    
    # 2. Wait for images (optional, can be slow)
    if wait_images:
        wait_for_images_loaded(driver, cfg.timeout)
    
    # 3. Wait for any AJAX
    wait_for_ajax_complete(driver, 5)
    
    # 4. Final safety wait
    time.sleep(0.5)
    
    if cfg.debug:
        print(f"  ✓ Page fully loaded")


def wait_for_url_contains(driver, substr: str, timeout: int):
    WebDriverWait(driver, timeout).until(EC.url_contains(substr))


def debug_page(driver, cfg: Config, context: str):
    """Print debug info about current page"""
    if cfg.debug:
        print(f"\n=== DEBUG: {context} ===")
        print(f"Current URL: {driver.current_url}")
        print(f"Page Title: {driver.title}")
        print(f"Ready State: {driver.execute_script('return document.readyState')}")
        try:
            jquery_loaded = driver.execute_script('return typeof jQuery != "undefined"')
            print(f"jQuery Loaded: {jquery_loaded}")
            if jquery_loaded:
                ajax_active = driver.execute_script('return jQuery.active')
                print(f"Active AJAX: {ajax_active}")
        except:
            print("jQuery: Not available or error checking")
        print("=" * 50 + "\n")


def safe_navigate(driver, cfg: Config, url: str, wait_images: bool = False):
    """Navigate to URL and wait for complete load"""
    if cfg.debug:
        print(f"Navigating to: {url}")
    driver.get(url)
    wait_fully_loaded(driver, cfg, wait_images)


def login(driver, cfg: Config):
    safe_navigate(driver, cfg, cfg.base_url.rstrip('/') + '/login')
    debug_page(driver, cfg, "Login page loaded")
    
    WebDriverWait(driver, cfg.timeout).until(EC.presence_of_element_located((By.NAME, 'email')))
    WebDriverWait(driver, cfg.timeout).until(EC.element_to_be_clickable((By.NAME, 'email')))
    
    driver.find_element(By.NAME, 'email').clear()
    driver.find_element(By.NAME, 'email').send_keys(cfg.email)
    driver.find_element(By.NAME, 'password').clear()
    driver.find_element(By.NAME, 'password').send_keys(cfg.password)
    
    login_button = WebDriverWait(driver, cfg.timeout).until(
        EC.element_to_be_clickable((By.XPATH, "//button[contains(., 'Sign In')]"))
    )
    login_button.click()
    
    # Wait for redirect and page load
    time.sleep(2)
    wait_fully_loaded(driver, cfg)
    debug_page(driver, cfg, "After login")
    
    try:
        wait_for_url_contains(driver, '/dashboard', cfg.timeout)
    except TimeoutException:
        wait_for_url_contains(driver, '/', cfg.timeout)


def create_vendor(driver, cfg: Config, name: str) -> None:
    safe_navigate(driver, cfg, cfg.base_url.rstrip('/') + '/master/vendors/create')
    debug_page(driver, cfg, "Vendor create page")
    
    try:
        WebDriverWait(driver, cfg.timeout).until(
            EC.presence_of_element_located((By.CSS_SELECTOR, '#formVendor'))
        )
    except TimeoutException:
        print("Warning: #formVendor not found, trying alternative selectors...")
        WebDriverWait(driver, cfg.timeout).until(
            EC.presence_of_element_located((By.CSS_SELECTOR, 'form'))
        )
    
    # Wait for input to be interactable
    nama_field = WebDriverWait(driver, cfg.timeout).until(
        EC.element_to_be_clickable((By.CSS_SELECTOR, '#nama_vendor'))
    )
    nama_field.clear()
    nama_field.send_keys(name)
    
    try:
        wa_field = driver.find_element(By.CSS_SELECTOR, '#no_wa')
        wa_field.clear()
        wa_field.send_keys('081234567890')
    except NoSuchElementException:
        pass
    
    submit_button = WebDriverWait(driver, cfg.timeout).until(
        EC.element_to_be_clickable((By.XPATH, "//button[contains(., 'Simpan Data Vendor')]"))
    )
    submit_button.click()
    
    # Wait for submit and redirect
    time.sleep(2)
    wait_fully_loaded(driver, cfg)
    debug_page(driver, cfg, "After vendor submit")
    wait_for_url_contains(driver, '/master/vendors', cfg.timeout)


def create_customer(driver, cfg: Config, name: str) -> None:
    safe_navigate(driver, cfg, cfg.base_url.rstrip('/') + '/master/customers/create')
    debug_page(driver, cfg, "Customer create page")
    
    try:
        WebDriverWait(driver, cfg.timeout).until(
            EC.presence_of_element_located((By.CSS_SELECTOR, '#formCustomer'))
        )
    except TimeoutException:
        print("Warning: #formCustomer not found, trying alternative selectors...")
        try:
            WebDriverWait(driver, cfg.timeout).until(
                EC.presence_of_element_located((By.CSS_SELECTOR, '#nama_customer'))
            )
        except TimeoutException:
            WebDriverWait(driver, cfg.timeout).until(
                EC.presence_of_element_located((By.CSS_SELECTOR, 'form'))
            )
    
    # Wait for input to be interactable
    nama_field = WebDriverWait(driver, cfg.timeout).until(
        EC.element_to_be_clickable((By.CSS_SELECTOR, '#nama_customer'))
    )
    nama_field.clear()
    nama_field.send_keys(name)
    
    try:
        wa_field = driver.find_element(By.CSS_SELECTOR, '#no_wa')
        wa_field.clear()
        wa_field.send_keys('089999999999')
    except NoSuchElementException:
        pass
    
    submit_button = WebDriverWait(driver, cfg.timeout).until(
        EC.element_to_be_clickable((By.XPATH, "//button[contains(., 'Simpan Data Customer')]"))
    )
    submit_button.click()
    
    # Wait for submit and redirect
    time.sleep(2)
    wait_fully_loaded(driver, cfg)
    debug_page(driver, cfg, "After customer submit")
    wait_for_url_contains(driver, '/master/customers', cfg.timeout)


def create_gudang(driver, cfg: Config, name: str) -> Optional[str]:
    """Create gudang via UI. Return the name if created, or None if not accessible."""
    safe_navigate(driver, cfg, cfg.base_url.rstrip('/') + '/master/gudangs/create')
    debug_page(driver, cfg, "Gudang create page")
    
    try:
        WebDriverWait(driver, cfg.timeout).until(
            EC.presence_of_element_located((By.CSS_SELECTOR, '#formGudang'))
        )
    except TimeoutException:
        print("Warning: Cannot access gudang form")
        return None
    
    # Wait for input to be interactable
    nama_field = WebDriverWait(driver, cfg.timeout).until(
        EC.element_to_be_clickable((By.CSS_SELECTOR, '#nama_gudang'))
    )
    nama_field.clear()
    nama_field.send_keys(name)
    
    try:
        desc_field = driver.find_element(By.CSS_SELECTOR, '#deskripsi')
        desc_field.clear()
        desc_field.send_keys('Gudang untuk pengujian Selenium')
    except NoSuchElementException:
        pass
    
    submit_button = WebDriverWait(driver, cfg.timeout).until(
        EC.element_to_be_clickable((By.XPATH, "//button[contains(., 'Simpan Data Gudang')]"))
    )
    submit_button.click()
    
    # Wait for submit and redirect
    time.sleep(2)
    wait_fully_loaded(driver, cfg)
    debug_page(driver, cfg, "After gudang submit")
    wait_for_url_contains(driver, '/master/gudangs', cfg.timeout)
    return name


def create_barangs_one_by_one(driver, cfg: Config, prefix: str, count: int):
    """Create barangs one by one through UI, visiting index page after each creation"""
    total_done = 0
    
    for i in range(1, count + 1):
        # Navigate to create page
        safe_navigate(driver, cfg, cfg.base_url.rstrip('/') + '/master/barangs/create')
        debug_page(driver, cfg, f"Barang create page #{i}")
        
        try:
            WebDriverWait(driver, cfg.timeout).until(
                EC.presence_of_element_located((By.CSS_SELECTOR, '#formBarang'))
            )
        except TimeoutException:
            print(f"Warning: #formBarang not found for item {i}, trying alternative selectors...")
            WebDriverWait(driver, cfg.timeout).until(
                EC.presence_of_element_located((By.CSS_SELECTOR, 'form'))
            )
        
        # Fill form fields
        barcode = f"{prefix}-{str(i).zfill(4)}"
        kode = f"KD-{prefix}-{str(i).zfill(4)}"
        nama = f"Barang {prefix} {str(i).zfill(4)}"
        
        # Barcode
        try:
            barcode_field = WebDriverWait(driver, cfg.timeout).until(
                EC.element_to_be_clickable((By.CSS_SELECTOR, '#barcode_barang'))
            )
            barcode_field.clear()
            barcode_field.send_keys(barcode)
        except (NoSuchElementException, TimeoutException):
            print(f"Warning: barcode field not found for item {i}")
        
        # Kode
        try:
            kode_field = WebDriverWait(driver, cfg.timeout).until(
                EC.element_to_be_clickable((By.CSS_SELECTOR, '#kode_barang'))
            )
            kode_field.clear()
            kode_field.send_keys(kode)
        except (NoSuchElementException, TimeoutException):
            print(f"Warning: kode field not found for item {i}")
        
        # Nama (required)
        nama_field = WebDriverWait(driver, cfg.timeout).until(
            EC.element_to_be_clickable((By.CSS_SELECTOR, '#nama_barang'))
        )
        nama_field.clear()
        nama_field.send_keys(nama)
        
        # Satuan
        try:
            satuan_field = driver.find_element(By.CSS_SELECTOR, '#satuan')
            # Check if it's a select element
            if satuan_field.tag_name.lower() == 'select':
                from selenium.webdriver.support.select import Select
                select = Select(satuan_field)
                try:
                    select.select_by_visible_text('PCS')
                except:
                    try:
                        select.select_by_value('PCS')
                    except:
                        # Just use the first available option
                        if len(select.options) > 0:
                            select.select_by_index(0)
            else:
                # It's an input field
                try:
                    satuan_field.clear()
                    satuan_field.send_keys('PCS')
                except:
                    # Field might be readonly, just skip
                    pass
        except NoSuchElementException:
            pass
        
        # Submit form
        submit_button = WebDriverWait(driver, cfg.timeout).until(
            EC.element_to_be_clickable((By.XPATH, "//button[contains(., 'Simpan Data Barang')]"))
        )
        submit_button.click()
        
        # Wait for submit and redirect to index
        time.sleep(2)
        wait_fully_loaded(driver, cfg)
        debug_page(driver, cfg, f"After barang #{i} submit")
        
        try:
            wait_for_url_contains(driver, '/master/barangs', cfg.timeout)
            total_done += 1
            print(f"✓ Created barang {i}/{count}: {nama}")
        except TimeoutException:
            print(f"✗ Warning: Failed to confirm creation of barang {i}")
        
        # Brief pause to see the index page
        time.sleep(0.5)
    
    return total_done


def exec_async(driver, script: str, args: list, timeout_sec: int):
    driver.set_script_timeout(timeout_sec)
    return driver.execute_async_script(script, *args)


def collect_created_barang_ids(driver, cfg: Config, prefix: str, expected_count: int, per_page: int = 100, max_wait_sec: int = 120):
    safe_navigate(driver, cfg, cfg.base_url.rstrip('/') + '/outbound/pengeluaran_barangs/create')
    debug_page(driver, cfg, "Pengeluaran create page for collecting IDs")
    
    WebDriverWait(driver, cfg.timeout).until(
        EC.presence_of_element_located((By.CSS_SELECTOR, 'meta[name="csrf-token"]'))
    )
    
    # Wait for any Select2 initialization
    wait_for_ajax_complete(driver, 5)

    ids = []
    started = time.time()
    page = 1
    while True:
        js = r"""
            const q = arguments[0];
            const page = arguments[1];
            const perPage = arguments[2];
            const done = arguments[arguments.length - 1];
            fetch(`/inbound/ajax/barangs/modal?q=${encodeURIComponent(q)}&per_page=${perPage}&page=${page}`, { headers: { 'Accept':'application/json' } })
              .then(r=>r.json())
              .then(js=>done({ok:true, data: js}))
              .catch(e=>done({ok:false, error: String(e)}));
        """
        res = exec_async(driver, js, [prefix, page, per_page], timeout_sec=30)
        if not res or not res.get('ok'):
            if time.time() - started > max_wait_sec:
                raise RuntimeError(f"Failed to load barang list: {res}")
            time.sleep(2)
            continue
        data = res['data']
        rows = data.get('data', [])
        for row in rows:
            if prefix in (row.get('kode_barang') or '') or prefix in (row.get('nama_barang') or ''):
                ids.append(int(row['id']))
        total = int(data.get('total', 0))
        curr = int(data.get('current_page', page))
        per = int(data.get('per_page', per_page))

        if curr * per >= total:
            break
        page += 1

        if time.time() - started > max_wait_sec:
            break

    ids = list(dict.fromkeys(ids))
    if len(ids) < expected_count:
        print(f"Warning: collected {len(ids)} of expected {expected_count}. Proceeding with available IDs.")
    return ids


def create_pengeluaran_with_items(driver, cfg: Config, customer_name: Optional[str], gudang_name: Optional[str], barang_ids: List[int]):
    safe_navigate(driver, cfg, cfg.base_url.rstrip('/') + '/outbound/pengeluaran_barangs/create')
    debug_page(driver, cfg, "Pengeluaran create page")
    
    WebDriverWait(driver, cfg.timeout).until(
        EC.presence_of_element_located((By.ID, 'out-form'))
    )
    
    # Wait for Select2 to initialize
    wait_for_ajax_complete(driver, 5)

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
    
    # Wait for Select2 change events to complete
    time.sleep(1)
    wait_for_ajax_complete(driver, 5)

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
    
    # Wait for fallback Select2 events
    if not (customer_name and gudang_name):
        time.sleep(1)
        wait_for_ajax_complete(driver, 5)
    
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

    qty_min = cfg.qty_min
    qty_max = cfg.qty_max
    idx = 0
    chunk = 200
    form_js = """
        const items = arguments[0];
        const f = document.getElementById('out-form');
        items.forEach(p => {
            const [idx, id, qty] = p;
            const i1 = document.createElement('input'); i1.type='hidden'; i1.name=`items[${idx}][barang_id]`; i1.value=String(id); f.appendChild(i1);
            const i2 = document.createElement('input'); i2.type='hidden'; i2.name=`items[${idx}][qty]`; i2.value=String(qty); f.appendChild(i2);
            const i3 = document.createElement('input'); i3.type='hidden'; i3.name=`items[${idx}][satuan]`; i3.value='PCS'; f.appendChild(i3);
        });
        return items.length;
    """
    
    print(f"Adding {len(barang_ids)} items to form...")
    while idx < len(barang_ids):
        sub = barang_ids[idx: idx + chunk]
        pairs = [[idx + j, bid, random.randint(qty_min, qty_max)] for j, bid in enumerate(sub)]
        driver.execute_script(form_js, pairs)
        idx += len(sub)
        if idx % 500 == 0:
            print(f"Added {idx}/{len(barang_ids)} items...")

    try:
        submit_button = WebDriverWait(driver, cfg.timeout).until(
            EC.element_to_be_clickable((By.XPATH, "//button[contains(., 'Simpan')]"))
        )
        submit_button.click()
    except NoSuchElementException:
        driver.find_element(By.CSS_SELECTOR, 'form#out-form').submit()

    # Wait for submit and redirect
    time.sleep(3)
    wait_fully_loaded(driver, cfg)
    debug_page(driver, cfg, "After pengeluaran submit")
    wait_for_url_contains(driver, '/outbound/pengeluaran_barangs', max(cfg.timeout, 30))


def main():
    parser = argparse.ArgumentParser(description='Selenium E2E: Pengeluaran with 1000 items')
    parser.add_argument('--base-url', default=os.environ.get('BASE_URL', 'http://localhost:8000'))
    parser.add_argument('--email', default=os.environ.get('EMAIL'), required=False)
    parser.add_argument('--password', default=os.environ.get('PASSWORD'), required=False)
    parser.add_argument('--count', type=int, default=int(os.environ.get('COUNT', '2')))
    parser.add_argument('--qty-min', type=int, default=int(os.environ.get('QTY_MIN', '2')))
    parser.add_argument('--qty-max', type=int, default=int(os.environ.get('QTY_MAX', '2')))
    parser.add_argument('--browser', default=os.environ.get('BROWSER', 'chrome'), choices=['chrome', 'firefox'])
    parser.add_argument('--chrome-binary', default=os.environ.get('CHROME_BINARY', None))
    parser.add_argument('--headless', action='store_true', help='Run headless')
    parser.add_argument('--debug', action='store_true', help='Enable debug output')
    parser.add_argument('--wait-images', action='store_true', help='Wait for all images to load (slower but more reliable)')

    args = parser.parse_args()
    if not args.email or not args.password:
        print('Please provide --email and --password (user must have create permissions).')
        sys.exit(2)

    cfg = Config(
        base_url=args.base_url,
        email=args.email,
        password=args.password,
        count=args.count,
        qty_min=args.qty_min,
        qty_max=args.qty_max,
        browser=args.browser,
        chrome_binary=args.chrome_binary,
        headless=args.headless,
        debug=args.debug,
    )

    print(f"Starting browser: {cfg.browser}")
    print(f"Page loading strategy: Wait for complete load + jQuery + AJAX")
    if args.wait_images:
        print("Image loading: Enabled (slower but more reliable)")
    
    driver = build_driver(cfg)
    driver.implicitly_wait(3)

    try:
        login(driver, cfg)
        print('✓ Logged in successfully')

        uniq = f"DUSKPY-{_ts()}-{_rand()}"
        vendor_name = f"Vendor {uniq}"
        customer_name = f"Customer {uniq}"
        gudang_name = f"Gudang {uniq}"

        print(f'\n→ Creating test data with prefix: {uniq}')
        
        print('→ Creating Vendor...')
        create_vendor(driver, cfg, vendor_name)
        print('✓ Vendor created')
        
        print('→ Creating Customer...')
        create_customer(driver, cfg, customer_name)
        print('✓ Customer created')
        
        print('→ Creating Gudang...')
        created_gudang = create_gudang(driver, cfg, gudang_name)
        if created_gudang:
            print('✓ Gudang created')
        else:
            print('⚠ Cannot create Gudang (no permission?). Will use existing gudang.')

        # Create barangs one by one through UI
        print(f'\n→ Creating {cfg.count} Barangs one by one (this will take a while)...')
        created = create_barangs_one_by_one(driver, cfg, uniq, cfg.count)
        print(f'✓ Total Barangs created: {created}')

        # Collect IDs back
        print('\n→ Collecting created Barang IDs...')
        ids = collect_created_barang_ids(driver, cfg, uniq, expected_count=cfg.count)
        if not ids:
            raise RuntimeError('No Barang IDs collected; cannot proceed.')
        print(f'✓ Collected {len(ids)} Barang IDs')

        # Create pengeluaran with items
        print(f'\n→ Creating Pengeluaran with {len(ids)} items...')
        create_pengeluaran_with_items(driver, cfg, customer_name, created_gudang, ids)
        print('✓ Pengeluaran created successfully!')
        
        print('\n' + '='*60)
        print('SUCCESS: All operations completed successfully!')
        print('='*60)

    except Exception as e:
        print(f"\n{'='*60}")
        print(f"✗ ERROR: {str(e)}")
        print('='*60)
        if cfg.debug:
            import traceback
            traceback.print_exc()
        raise
    finally:
        print("\n→ Closing browser...")
        try:
            driver.quit()
            print("✓ Browser closed")
        except Exception:
            pass


if __name__ == '__main__':
    main()