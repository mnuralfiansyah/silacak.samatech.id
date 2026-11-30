#!/usr/bin/env python3
import argparse
import os
import sys
import time
from dataclasses import dataclass
from typing import Optional, List, Tuple, Dict

from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import TimeoutException, NoSuchElementException


@dataclass
class Config:
    base_url: str
    email: str
    password: str
    browser: str
    chrome_binary: Optional[str]
    headless: bool
    timeout: int = 20


def build_driver(cfg: Config):
    browser = (cfg.browser or 'chrome').lower()
    if browser == 'firefox':
        from selenium.webdriver.firefox.service import Service as FirefoxService
        from selenium.webdriver.firefox.options import Options as FirefoxOptions

        options = FirefoxOptions()
        if cfg.headless:
            options.add_argument('-headless')
        service = FirefoxService()
        return webdriver.Firefox(service=service, options=options)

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
        return webdriver.Chrome(service=service, options=options)
    except Exception:
        from webdriver_manager.chrome import ChromeDriverManager  # type: ignore
        service = ChromeService(executable_path=ChromeDriverManager().install())
        return webdriver.Chrome(service=service, options=options)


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


def click_menu_by_href_or_nav(driver, href_suffix: str, timeout: int) -> bool:
    # Try to click a sidebar link with matching href suffix. If not found, navigate directly.
    try:
        selector = f"a[href$='{href_suffix}']"
        el = WebDriverWait(driver, 3).until(EC.element_to_be_clickable((By.CSS_SELECTOR, selector)))
        driver.execute_script("arguments[0].scrollIntoView({block:'center'});", el)
        el.click()
        return True
    except Exception:
        # Fallback: direct navigation
        driver.get(href_suffix if href_suffix.startswith('http') else driver.current_url.split('/')[0] + '//' + driver.current_url.split('/')[2] + href_suffix)
        return False


def page_ok(driver, timeout: int) -> Tuple[bool, str]:
    try:
        WebDriverWait(driver, timeout).until(EC.presence_of_element_located((By.CSS_SELECTOR, 'div.content-wrapper, section.content')))
        # Basic sanity: no obvious error keywords in title/body
        title = (driver.title or '').lower()
        body_txt = driver.find_element(By.TAG_NAME, 'body').text.lower()[:2000]
        for bad in ['exception', 'error', 'syntax error', 'whoops', '404', '500']:
            if bad in title or bad in body_txt:
                return False, f'Found error text: {bad}'
        return True, 'OK'
    except Exception as e:
        return False, f'Timeout/content missing: {e}'


def main():
    parser = argparse.ArgumentParser(description='Selenium menu sanity: click through master menus and verify loads')
    parser.add_argument('--base-url', default=os.environ.get('BASE_URL', 'http://localhost:8000'))
    parser.add_argument('--email', default=os.environ.get('EMAIL', 'admin'))
    parser.add_argument('--password', default=os.environ.get('PASSWORD', 'admin'))
    parser.add_argument('--browser', default=os.environ.get('BROWSER', 'chrome'), choices=['chrome', 'firefox'])
    parser.add_argument('--chrome-binary', default=os.environ.get('CHROME_BINARY'))
    parser.add_argument('--headless', action='store_true')
    args = parser.parse_args()

    cfg = Config(
        base_url=args.base_url,
        email=args.email,
        password=args.password,
        browser=args.browser,
        chrome_binary=args.chrome_binary,
        headless=args.headless,
    )

    # Menu paths to verify (href suffixes)
    base = cfg.base_url.rstrip('/')
    menus: Dict[str, str] = {
        'Barang': f"{base}/master/barangs",
        'Vendor': f"{base}/master/vendors",
        'Ekspedisi': f"{base}/master/ekspedisis",
        'Kurir': f"{base}/master/kurirs",
        'Sekolah': f"{base}/master/customers",
        'Siswa': f"{base}/master/siswas",
        'Gudang': f"{base}/master/gudangs",
        'Setting': f"{base}/master/settings",
        'Kota': f"{base}/master/kotas",
        'Kecamatan': f"{base}/master/kecamatans",
        'Users': f"{base}/master/users",
        'Roles': f"{base}/master/roles",
    }

    print(f"Starting browser: {cfg.browser}")
    driver = build_driver(cfg)
    driver.implicitly_wait(2)

    results: List[Tuple[str, bool, str, bool]] = []  # (label, ok, note, clicked)
    try:
        login(driver, cfg)
        print('Logged in.')
        for label, href in menus.items():
            print(f"Checking menu: {label} -> {href}")
            clicked = click_menu_by_href_or_nav(driver, href_suffix=href, timeout=cfg.timeout)
            ok, note = page_ok(driver, timeout=cfg.timeout)
            results.append((label, ok, note, clicked))
            time.sleep(0.4)
    finally:
        try:
            driver.quit()
        except Exception:
            pass

    # Report
    print("\nSummary:")
    fail = 0
    for label, ok, note, clicked in results:
        status = 'PASS' if ok else 'FAIL'
        click_note = 'clicked' if clicked else 'navigated'
        print(f" - {label:12s}: {status} ({click_note}) - {note}")
        if not ok:
            fail += 1

    if fail:
        sys.exit(1)


if __name__ == '__main__':
    main()

