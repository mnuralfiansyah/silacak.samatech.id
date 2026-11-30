#!/usr/bin/env python3
import argparse
import os
import random
import string
import sys
import time
from dataclasses import dataclass
from typing import Optional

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
    browser: str
    chrome_binary: Optional[str]
    headless: bool
    timeout: int = 30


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


def fill_if_present(driver, by, selector, value):
    try:
        el = driver.find_element(by, selector)
        el.clear()
        if value is not None:
            el.send_keys(value)
    except NoSuchElementException:
        pass


def select_if_present(driver, name, value_or_text):
    try:
        el = driver.find_element(By.NAME, name)
        # try by value first
        try:
            el.find_element(By.CSS_SELECTOR, f'option[value="{value_or_text}"]').click()
            return
        except NoSuchElementException:
            pass
        # then by text via JS
        driver.execute_script(
            "const sel=arguments[0],txt=arguments[1]; for(const o of sel.options){ if((o.textContent||'').trim()==txt){ sel.value=o.value; if(window.$) window.$(sel).val(o.value).trigger('change'); break; } }",
            el, value_or_text
        )
    except NoSuchElementException:
        pass


def create_one_siswa(driver, cfg: Config, idx: int):
    driver.get(cfg.base_url.rstrip('/') + '/master/siswas/create')
    WebDriverWait(driver, cfg.timeout).until(EC.presence_of_element_located((By.ID, 'formSiswa')))

    prefix = _rand(4)
    # Step 1 – Identitas Pribadi
    fill_if_present(driver, By.NAME, 'nis', f"{int(time.time())%1000000:06d}{idx:02d}")
    fill_if_present(driver, By.NAME, 'nisn', f"{random.randint(1000000000, 9999999999)}")
    nama = f"Siswa {prefix} {idx:03d}"
    fill_if_present(driver, By.NAME, 'nama_lengkap', nama)
    fill_if_present(driver, By.NAME, 'nama_panggilan', f"{prefix}{idx:02d}")
    select_if_present(driver, 'jenis_kelamin', 'L')
    fill_if_present(driver, By.NAME, 'agama', 'Islam')
    fill_if_present(driver, By.NAME, 'tempat_lahir', 'Bandung')
    fill_if_present(driver, By.NAME, 'tanggal_lahir', '2007-{:02d}-{:02d}'.format(1 + (idx % 12), 1 + (idx % 28)))
    fill_if_present(driver, By.NAME, 'kewarganegaraan', 'Indonesia')
    fill_if_present(driver, By.NAME, 'golongan_darah', 'O')
    fill_if_present(driver, By.NAME, 'alamat_jalan', f"Jl. Contoh No.{idx}")
    fill_if_present(driver, By.NAME, 'rt', '01')
    fill_if_present(driver, By.NAME, 'rw', '02')
    fill_if_present(driver, By.NAME, 'kelurahan', 'Sukamaju')
    fill_if_present(driver, By.NAME, 'kecamatan', 'Andir')
    fill_if_present(driver, By.NAME, 'kota', 'Bandung')
    fill_if_present(driver, By.NAME, 'provinsi', 'Jawa Barat')
    fill_if_present(driver, By.NAME, 'kode_pos', '40123')
    fill_if_present(driver, By.NAME, 'no_hp_siswa', f"08{random.randint(100000000,999999999)}")
    fill_if_present(driver, By.NAME, 'email_siswa', f"{prefix.lower()}{idx}@mail.test")
    fill_if_present(driver, By.NAME, 'tinggi_badan', str(150 + (idx % 30)))
    fill_if_present(driver, By.NAME, 'berat_badan', str(45 + (idx % 30)))
    fill_if_present(driver, By.NAME, 'bahasa_sehari_hari', 'Indonesia')

    # Next to step 2
    driver.find_element(By.ID, 'btnNext').click()
    WebDriverWait(driver, cfg.timeout).until(EC.presence_of_element_located((By.NAME, 'nama_ayah')))

    # Step 2 – Data Keluarga
    fill_if_present(driver, By.NAME, 'nama_ayah', f"Ayah {prefix}")
    fill_if_present(driver, By.NAME, 'nik_ayah', f"{random.randint(1000000000000000,9999999999999999)}")
    fill_if_present(driver, By.NAME, 'ayah_tempat_lahir', 'Bandung')
    fill_if_present(driver, By.NAME, 'ayah_tanggal_lahir', '1980-05-15')
    fill_if_present(driver, By.NAME, 'pekerjaan_ayah', 'Wiraswasta')
    fill_if_present(driver, By.NAME, 'ayah_pendidikan', 'S1')
    fill_if_present(driver, By.NAME, 'ayah_penghasilan_per_bulan', '5000000')
    fill_if_present(driver, By.NAME, 'ayah_no_hp', f"08{random.randint(100000000,999999999)}")

    fill_if_present(driver, By.NAME, 'nama_ibu', f"Ibu {prefix}")
    fill_if_present(driver, By.NAME, 'nik_ibu', f"{random.randint(1000000000000000,9999999999999999)}")
    fill_if_present(driver, By.NAME, 'ibu_tempat_lahir', 'Bandung')
    fill_if_present(driver, By.NAME, 'ibu_tanggal_lahir', '1982-08-20')
    fill_if_present(driver, By.NAME, 'pekerjaan_ibu', 'Ibu Rumah Tangga')
    fill_if_present(driver, By.NAME, 'ibu_pendidikan', 'SMA')
    fill_if_present(driver, By.NAME, 'ibu_penghasilan_per_bulan', '0')
    fill_if_present(driver, By.NAME, 'ibu_no_hp', f"08{random.randint(100000000,999999999)}")

    fill_if_present(driver, By.NAME, 'nama_wali', f"Wali {prefix}")
    fill_if_present(driver, By.NAME, 'hubungan_wali', 'Paman')
    fill_if_present(driver, By.NAME, 'wali_pekerjaan', 'Karyawan')
    fill_if_present(driver, By.NAME, 'wali_pendidikan', 'SMA')
    fill_if_present(driver, By.NAME, 'alamat_wali', 'Alamat Wali')
    fill_if_present(driver, By.NAME, 'no_hp_wali', f"08{random.randint(100000000,999999999)}")

    # Next to step 3
    driver.find_element(By.ID, 'btnNext').click()
    WebDriverWait(driver, cfg.timeout).until(EC.presence_of_element_located((By.NAME, 'tahun_masuk')))

    # Step 3 – Data Akademik
    fill_if_present(driver, By.NAME, 'tahun_masuk', str(2022 + (idx % 3)))
    fill_if_present(driver, By.NAME, 'tingkat_kelas', str(10 + (idx % 3)))
    fill_if_present(driver, By.NAME, 'jurusan', 'IPA')
    fill_if_present(driver, By.NAME, 'status_siswa', 'aktif')
    fill_if_present(driver, By.NAME, 'nomor_ijazah', f"IJZ{prefix}{idx:03d}")
    fill_if_present(driver, By.NAME, 'tanggal_lulus', '')  # masih aktif
    fill_if_present(driver, By.NAME, 'kelas_paralel', 'A')
    fill_if_present(driver, By.NAME, 'wali_kelas', 'Pak Budi')

    # Next to step 4
    driver.find_element(By.ID, 'btnNext').click()
    WebDriverWait(driver, cfg.timeout).until(EC.presence_of_element_located((By.NAME, 'sekolah_asal')))

    # Step 4 – Sekolah Sebelumnya
    fill_if_present(driver, By.NAME, 'sekolah_asal', 'SMP Negeri 1')
    fill_if_present(driver, By.NAME, 'jenjang_sebelumnya', 'SMP')
    fill_if_present(driver, By.NAME, 'nomor_peserta_ujian_sebelumnya', f"{random.randint(1000000,9999999)}")
    fill_if_present(driver, By.NAME, 'npsn_sekolah_asal', f"{random.randint(10000000,99999999)}")
    fill_if_present(driver, By.NAME, 'alamat_sekolah_asal', 'Jl. Pendidikan 10')

    # Next to step 5
    driver.find_element(By.ID, 'btnNext').click()
    WebDriverWait(driver, cfg.timeout).until(EC.presence_of_element_located((By.NAME, 'disabilitas')))

    # Step 5 – Kondisi Khusus
    fill_if_present(driver, By.NAME, 'disabilitas', '')
    fill_if_present(driver, By.NAME, 'kebutuhan_khusus', '')
    fill_if_present(driver, By.NAME, 'prestasi', 'Juara 1 Fisika tingkat kota')
    fill_if_present(driver, By.NAME, 'riwayat_penyakit', 'Tidak ada')
    fill_if_present(driver, By.NAME, 'nomor_kartu_program_pemerintah', '')
    fill_if_present(driver, By.NAME, 'status_tempat_tinggal', 'Milik Orang Tua')
    fill_if_present(driver, By.NAME, 'transportasi', 'Motor')

    # Submit
    driver.find_element(By.ID, 'btnSubmit').click()
    wait_for_url_contains(driver, '/master/siswas', max(cfg.timeout, 30))


def main():
    parser = argparse.ArgumentParser(description='Selenium: create Siswa via 5-step form (human-like)')
    parser.add_argument('--base-url', default=os.environ.get('BASE_URL', 'http://localhost:8000'))
    parser.add_argument('--email', default=os.environ.get('EMAIL', 'admin'))
    parser.add_argument('--password', default=os.environ.get('PASSWORD', 'admin'))
    parser.add_argument('--count', type=int, default=int(os.environ.get('COUNT', '20')))
    parser.add_argument('--browser', default=os.environ.get('BROWSER', 'chrome'), choices=['chrome', 'firefox'])
    parser.add_argument('--chrome-binary', default=os.environ.get('CHROME_BINARY', None))
    parser.add_argument('--headless', action='store_true', help='Run headless')

    args = parser.parse_args()

    cfg = Config(
        base_url=args.base_url,
        email=args.email,
        password=args.password,
        count=args.count,
        browser=args.browser,
        chrome_binary=args.chrome_binary,
        headless=args.headless,
    )

    print(f"Starting browser: {cfg.browser}")
    driver = build_driver(cfg)
    driver.implicitly_wait(2)

    try:
        login(driver, cfg)
        print('Logged in.')
        for i in range(1, cfg.count + 1):
            print(f"Creating siswa {i}/{cfg.count}...")
            create_one_siswa(driver, cfg, i)
        print('All siswa created successfully.')
    finally:
        try:
            driver.quit()
        except Exception:
            pass


if __name__ == '__main__':
    main()

