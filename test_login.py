import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

URL = "http://127.0.0.1:8000/login"  # Sesuaikan dengan port/URL Laravel kalian

@pytest.fixture
def driver():
    d = webdriver.Chrome()
    d.get(URL)
    yield d
    d.quit()

def login(driver, email, password):
    WebDriverWait(driver, 10).until(
        EC.visibility_of_element_located((By.NAME, "email"))
    ).send_keys(email)
    driver.find_element(By.NAME, "password").send_keys(password)
    # Ganti selektor tombol sesuai atribut id / data-testid di Blade
    driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()

@pytest.mark.parametrize(
    "email,password,expected",
    [
        ("pengelola@smartpju.id", "password", "sukses"),      # TC-01: Valid
        ("pengelola@smartpju.id", "passwordsalah", "gagal"),  # TC-02: Password salah
        ("", "password", "kosong"),                           # TC-03: Email kosong
        ("pengelola@smartpju.id", "", "kosong"),              # TC-04: Password kosong
        ("tamu@smartpju.id", "password", "gagal"),            # TC-05: Email tidak terdaftar
    ],
    ids=["TC-01", "TC-02", "TC-03", "TC-04", "TC-05"],
)
def test_login(driver, email, password, expected):
    login(driver, email, password)
    if expected == "sukses":
        # Ganti '/dashboard' dengan rute halaman utama setelah login berhasil
        WebDriverWait(driver, 10).until(EC.url_contains("/dashboard"))
    elif expected == "gagal":
        pesan = WebDriverWait(driver, 10).until(
            EC.visibility_of_element_located((By.CSS_SELECTOR, "[role='alert']"))
        ).text
        assert "Email atau kata sandi tidak sesuai." in pesan
    else:
        # Tetap tertahan di halaman login saat field kosong
        assert "/login" in driver.current_url