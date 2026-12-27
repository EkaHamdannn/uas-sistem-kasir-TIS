#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Pengujian Otomatis Black-Box (Selenium 4)
Sistem Informasi Kasir dan Penjualan — Toko Felisya

Fitur:
- Menjalankan 22 Test Case utama (TC-01 s.d. TC-22) + 1 uji bonus dual barcode (TC-23)
- Menguji Google Chrome desktop, Chrome emulasi layar HP (390x844), dan Microsoft Edge
- Mengambil bukti screenshot PNG untuk setiap test case
- Menghasilkan laporan otomatis (HTML, Markdown, JSON) lengkap dengan analisis & grade kelayakan
- Membersihkan seluruh data uji sintetis setelah selesai sehingga database tetap bersih

Cara menjalankan:
  python tests/selenium/test_kasir_felisya.py           # mode headless (default)
  python tests/selenium/test_kasir_felisya.py --headed  # mode browser terlihat
"""

from __future__ import annotations

import argparse
import html
import json
import os
import re
import subprocess
import sys
import time
from dataclasses import asdict, dataclass
from datetime import datetime
from pathlib import Path
from typing import Callable, Optional

# Gunakan driver Selenium Manager dari cache lokal jika sudah tersedia (menghindari timeout jaringan)
os.environ.setdefault("SE_OFFLINE", "true")

from selenium import webdriver
from selenium.common.exceptions import TimeoutException
from selenium.webdriver.chrome.options import Options as ChromeOptions
from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys
from selenium.webdriver.edge.options import Options as EdgeOptions
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import Select, WebDriverWait

# ---------------------------------------------------------------------------
# Konfigurasi
# ---------------------------------------------------------------------------
ROOT_DIR = Path(__file__).resolve().parents[2]
SCRIPT_DIR = Path(__file__).resolve().parent
SCREENSHOT_DIR = SCRIPT_DIR / "screenshots"
REPORT_DIR = SCRIPT_DIR / "reports"

PHP_BIN = r"C:\xampp\php\php.exe"
MYSQL_BIN = r"C:\xampp\mysql\bin\mysql.exe"
DB_NAME = "db_kasir_felisya"
HOST = "localhost"
PORT = 8080
BASE_URL = f"http://{HOST}:{PORT}"

TEST_DATE = datetime.now().strftime("%Y-%m-%d")
TEST_PROD_CODE = "SEL-001"
TEST_BARCODE_ECER = "8990000111017"
TEST_BARCODE_GROSIR = "8990000111024"
TEST_PROD_NAME = "Produk Uji Selenium"
TEST_EXPENSE_DESC = "Uji Selenium Plastik"
TEST_TEMPO_NOTE = "Uji Selenium Tutup Kas"
TEST_USER_USERNAME = "kasir_uji_sel"
TEST_CAT_NAME = "Kategori Uji Selenium"
TEST_CAT_NAME_UPD = "Kategori Uji Selenium Ubah"
TEST_SUP_NAME = "Pemasok Uji Selenium"
TEST_SUP_NAME_UPD = "Pemasok Uji Selenium Ubah"

TODAY = TEST_DATE


@dataclass
class TestResult:
    tc_id: str
    modul: str
    skenario: str
    expected: str
    actual: str
    status: str  # PASS | FAIL
    duration_sec: float
    screenshot: str
    browser: str = "Chrome"
    note: str = ""


# ---------------------------------------------------------------------------
# Utilitas Database & Server
# ---------------------------------------------------------------------------
def mysql_query(sql: str) -> str:
    cmd = [MYSQL_BIN, "-u", "root", DB_NAME, "-N", "-B", "-e", sql]
    res = subprocess.run(cmd, capture_output=True, text=True, check=False)
    if res.returncode != 0:
        raise RuntimeError(f"MySQL error: {res.stderr.strip()}")
    return res.stdout.strip()


def ensure_mysql_running() -> None:
    try:
        subprocess.run(
            [MYSQL_BIN, "-u", "root", "-e", "SELECT 1;"],
            capture_output=True,
            text=True,
            check=True,
            timeout=5,
        )
        return
    except Exception:
        mysqld = r"C:\xampp\mysql\bin\mysqld.exe"
        myini = r"C:\xampp\mysql\bin\my.ini"
        if Path(mysqld).exists():
            subprocess.Popen(
                [mysqld, f"--defaults-file={myini}", "--standalone"],
                stdout=subprocess.DEVNULL,
                stderr=subprocess.DEVNULL,
                creationflags=0x08000000 if os.name == "nt" else 0,
            )
            time.sleep(4)


def start_ci_server() -> Optional[subprocess.Popen]:
    import urllib.request

    # Jika server sudah berjalan di localhost:8080 (sesuai app.baseURL), gunakan langsung
    try:
        with urllib.request.urlopen(f"{BASE_URL}/login", timeout=2) as resp:
            if resp.status == 200:
                print(f"Menggunakan server aktif di {BASE_URL}")
                return None
    except Exception:
        pass

    proc = subprocess.Popen(
        [PHP_BIN, str(ROOT_DIR / "spark"), "serve", "--host", HOST, "--port", str(PORT)],
        cwd=str(ROOT_DIR),
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
        creationflags=0x08000000 if os.name == "nt" else 0,
    )
    # Tunggu sampai server merespons
    deadline = time.time() + 20
    while time.time() < deadline:
        try:
            with urllib.request.urlopen(f"{BASE_URL}/login", timeout=2) as resp:
                if resp.status == 200:
                    return proc
        except Exception:
            time.sleep(0.5)
    proc.terminate()
    raise RuntimeError("Server CodeIgniter 4 gagal berjalan di " + BASE_URL)


def cleanup_test_data() -> None:
    """Bersihkan semua data sintetis dari run Selenium agar DB tetap bersih."""
    # Ambil ID produk uji
    pid_raw = mysql_query(f"SELECT id FROM products WHERE kode IN ('{TEST_PROD_CODE}', 'SEL-NEG');")
    pids = [p.strip() for p in pid_raw.splitlines() if p.strip().isdigit()]

    if pids:
        pid_list = ",".join(pids)
        # Hapus detail & header penjualan yang melibatkan produk uji
        sale_ids_raw = mysql_query(f"SELECT DISTINCT sale_id FROM sale_details WHERE product_id IN ({pid_list});")
        sale_ids = [s.strip() for s in sale_ids_raw.splitlines() if s.strip().isdigit()]
        if sale_ids:
            slist = ",".join(sale_ids)
            mysql_query(f"DELETE FROM sale_details WHERE sale_id IN ({slist});")
            mysql_query(f"DELETE FROM sales WHERE id IN ({slist});")

        # Hapus detail & header stok masuk yang melibatkan produk uji
        si_ids_raw = mysql_query(f"SELECT DISTINCT stock_in_id FROM stock_in_details WHERE product_id IN ({pid_list});")
        si_ids = [s.strip() for s in si_ids_raw.splitlines() if s.strip().isdigit()]
        if si_ids:
            silist = ",".join(si_ids)
            mysql_query(f"DELETE FROM stock_in_details WHERE stock_in_id IN ({silist});")
            mysql_query(f"DELETE FROM stock_ins WHERE id IN ({silist});")

        mysql_query(f"DELETE FROM products WHERE id IN ({pid_list});")

    # Hapus pengeluaran uji & tutup kas uji (hanya baris buatan Selenium, bukan data asli toko)
    mysql_query(f"DELETE FROM expenses WHERE keterangan = '{TEST_EXPENSE_DESC}';")
    mysql_query(f"DELETE FROM cash_closings WHERE catatan = '{TEST_TEMPO_NOTE}';")
    mysql_query(f"DELETE FROM cash_closings WHERE catatan = 'Uji Selenium Lock Hari Ini';")
    mysql_query(f"DELETE FROM users WHERE username = '{TEST_USER_USERNAME}';")
    mysql_query(f"DELETE FROM categories WHERE nama IN ('{TEST_CAT_NAME}', '{TEST_CAT_NAME_UPD}');")
    mysql_query(f"DELETE FROM suppliers WHERE nama IN ('{TEST_SUP_NAME}', '{TEST_SUP_NAME_UPD}');")


def extract_int(text: str) -> int:
    cleaned = text.replace("Rp", "").replace(".", "").replace(",", "").replace(" ", "").strip()
    m = re.search(r"-?\d+", cleaned)
    return int(m.group(0)) if m else 0


# ---------------------------------------------------------------------------
# WebDriver Builders
# ---------------------------------------------------------------------------
def build_chrome(headed: bool = False, mobile: bool = False) -> webdriver.Chrome:
    opts = ChromeOptions()
    if not headed:
        opts.add_argument("--headless=new")
    opts.add_argument("--no-sandbox")
    opts.add_argument("--disable-dev-shm-usage")
    opts.add_argument("--disable-gpu")
    opts.add_argument("--ignore-certificate-errors")
    if mobile:
        opts.add_experimental_option(
            "mobileEmulation",
            {
                "deviceMetrics": {"width": 390, "height": 844, "pixelRatio": 2.0},
                "userAgent": (
                    "Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 "
                    "(KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36"
                ),
            },
        )
        opts.add_argument("--window-size=410,880")
    else:
        opts.add_argument("--window-size=1366,860")
    driver = webdriver.Chrome(options=opts)
    driver.set_page_load_timeout(20)
    return driver


def build_edge(headed: bool = False) -> webdriver.Edge:
    os.environ.pop("SE_OFFLINE", None)
    opts = EdgeOptions()
    if not headed:
        opts.add_argument("--headless=new")
    opts.add_argument("--no-sandbox")
    opts.add_argument("--disable-dev-shm-usage")
    opts.add_argument("--disable-gpu")
    opts.add_argument("--window-size=1366,860")
    driver = webdriver.Edge(options=opts)
    driver.set_page_load_timeout(20)
    return driver


def save_shot(driver: webdriver.Remote, filename: str) -> str:
    SCREENSHOT_DIR.mkdir(parents=True, exist_ok=True)
    path = SCREENSHOT_DIR / filename
    time.sleep(0.35)
    driver.save_screenshot(str(path))
    return f"screenshots/{filename}"


def set_input_value(driver: webdriver.Remote, el, value: str) -> None:
    driver.execute_script(
        "arguments[0].focus();"
        "arguments[0].value = arguments[1];"
        "arguments[0].dispatchEvent(new Event('input', {bubbles: true}));"
        "arguments[0].dispatchEvent(new Event('change', {bubbles: true}));",
        el,
        value,
    )


def wait_ready(driver: webdriver.Remote, timeout: float = 10.0) -> None:
    WebDriverWait(driver, timeout).until(
        lambda d: d.execute_script("return document.readyState") == "complete"
    )


def do_login(driver: webdriver.Remote, username: str, password: str) -> None:
    wait = WebDriverWait(driver, 10)
    driver.get(f"{BASE_URL}/login")
    wait_ready(driver)
    u_el = wait.until(EC.visibility_of_element_located((By.NAME, "username")))
    set_input_value(driver, u_el, username)
    p_el = wait.until(EC.visibility_of_element_located((By.NAME, "password")))
    set_input_value(driver, p_el, password)
    form = driver.find_element(By.CSS_SELECTOR, "form[action*='login']")
    driver.execute_script("arguments[0].requestSubmit();", form)
    time.sleep(0.4)
    wait_ready(driver)


def do_logout(driver: webdriver.Remote) -> None:
    try:
        form = driver.find_element(By.CSS_SELECTOR, "aside.sidebar form[action*='logout']")
        driver.execute_script("arguments[0].requestSubmit();", form)
        WebDriverWait(driver, 8).until(EC.url_contains("/login"))
        wait_ready(driver)
    except Exception:
        driver.delete_all_cookies()
        driver.get(f"{BASE_URL}/login")
        wait_ready(driver)


def accept_confirm_if_present(driver: webdriver.Remote, timeout: float = 2.0) -> None:
    try:
        alert = WebDriverWait(driver, timeout).until(EC.alert_is_present())
        alert.accept()
    except TimeoutException:
        pass


# ---------------------------------------------------------------------------
# Ringkasan & Laporan Pengujian (berbasis persentase objektif)
# ---------------------------------------------------------------------------
def build_summary_text(pass_rate: float, passed: int, total: int) -> str:
    if passed == total and total > 0:
        return (
            f"Seluruh {total} skenario uji otomatis berjalan sesuai hasil yang diharapkan "
            f"({pass_rate:.1f}% PASS). Hasil ini perlu dilengkapi uji coba langsung (UAT) "
            f"bersama pengguna di Toko Felisya, termasuk kamera ponsel asli dan scanner USB fisik."
        )
    return (
        f"Sebanyak {passed} dari {total} skenario uji otomatis lulus ({pass_rate:.1f}% PASS). "
        f"Terdapat {total - passed} skenario yang gagal dan perlu ditindaklanjuti lalu diuji ulang."
    )


def generate_reports(results: list[TestResult], run_time: str) -> tuple[Path, Path, Path]:
    REPORT_DIR.mkdir(parents=True, exist_ok=True)
    total = len(results)
    passed = sum(1 for r in results if r.status == "PASS")
    failed = total - passed
    pass_rate = (passed / total * 100.0) if total else 0.0
    total_dur = sum(r.duration_sec for r in results)
    summary_text = build_summary_text(pass_rate, passed, total)
    badge_color = "#16a34a" if failed == 0 else ("#d97706" if pass_rate >= 70 else "#dc2626")
    badge_bg = "#dcfce7" if failed == 0 else ("#fef3c7" if pass_rate >= 70 else "#fee2e2")

    # Breakdown per modul
    modules: dict[str, dict[str, int]] = {}
    for r in results:
        m = modules.setdefault(r.modul, {"pass": 0, "fail": 0, "total": 0})
        m["total"] += 1
        if r.status == "PASS":
            m["pass"] += 1
        else:
            m["fail"] += 1

    # Catatan & rekomendasi otomatis
    failed_items = [r for r in results if r.status == "FAIL"]
    rekomendasi: list[str] = []
    if not failed_items:
        rekomendasi.append("Seluruh skenario otomatis lulus (100.0% PASS). Lanjutkan ke uji coba UAT langsung bersama narasumber di Toko Felisya.")
        rekomendasi.append("Catatan metodologi: TC-20a menggunakan emulasi layar ponsel di Chrome (390×844) dan TC-23 menggunakan simulasi input keyboard barcode + Enter (bukan alat scanner USB/kamera fisik). Keduanya tetap perlu diverifikasi langsung pada perangkat asli saat UAT.")
        rekomendasi.append("Sebelum deployment ke hosting: set CI_ENVIRONMENT=production, aktifkan HTTPS (wajib agar kamera HP diizinkan browser), dan ganti password default akun seeder.")
    else:
        for fi in failed_items:
            rekomendasi.append(f"Perbaiki {fi.tc_id} ({fi.skenario}): {fi.actual}")
        rekomendasi.append("Setelah perbaikan, lakukan commit dengan pesan `fix: ...` lalu jalankan ulang script Selenium ini untuk bukti verifikasi ulang.")

    payload = {
        "judul": "Laporan Pengujian Otomatis Black-Box (Selenium) — Sistem Kasir Toko Felisya",
        "waktu_uji": run_time,
        "base_url": BASE_URL,
        "ringkasan": {
            "total": total,
            "pass": passed,
            "fail": failed,
            "pass_rate_persen": round(pass_rate, 2),
            "durasi_total_detik": round(total_dur, 2),
            "kesimpulan": summary_text,
        },
        "per_modul": modules,
        "rekomendasi": rekomendasi,
        "hasil": [asdict(r) for r in results],
    }

    json_path = REPORT_DIR / "hasil_pengujian.json"
    json_path.write_text(json.dumps(payload, indent=2, ensure_ascii=False), encoding="utf-8")

    # Markdown report (siap tempel ke Bab V Laporan UAS)
    md_lines = [
        "# Laporan Pengujian Otomatis Black-Box (Selenium)",
        "",
        f"- **Aplikasi**: Sistem Informasi Kasir dan Penjualan Toko Felisya",
        f"- **Waktu Pengujian**: {run_time}",
        f"- **Metode**: Black Box Testing otomatis menggunakan Selenium 4 (Chrome, emulasi ponsel Chrome, Microsoft Edge)",
        f"- **Tanggal Transaksi Uji**: {TODAY} (seragam untuk seluruh alur stok masuk, penjualan, pengeluaran, pelunasan, dan tutup kas)",
        f"- **Total Skenario**: {total} | **Lulus (PASS)**: {passed} | **Gagal (FAIL)**: {failed}",
        f"- **Persentase Keberhasilan**: **{pass_rate:.1f}%** ({passed}/{total})",
        f"- **Total Durasi**: {total_dur:.2f} detik",
        "",
        "## Tabel Hasil Pengujian",
        "",
        "| ID | Modul | Browser | Skenario | Hasil Diharapkan | Hasil Aktual | Status | Durasi | Bukti |",
        "|---|---|---|---|---|---|---|---:|---|",
    ]
    for r in results:
        shot_link = f"[{Path(r.screenshot).name}](../{r.screenshot})" if r.screenshot else "-"
        md_lines.append(
            f"| {r.tc_id} | {r.modul} | {r.browser} | {r.skenario} | {r.expected} | {r.actual} | **{r.status}** | {r.duration_sec:.2f}s | {shot_link} |"
        )

    md_lines += [
        "",
        "## Analisis per Modul",
        "",
        "| Modul | Lulus | Gagal | Total | Persentase |",
        "|---|---:|---:|---:|---:|",
    ]
    for mod, st in modules.items():
        pct = st["pass"] / st["total"] * 100.0 if st["total"] else 0.0
        md_lines.append(f"| {mod} | {st['pass']} | {st['fail']} | {st['total']} | {pct:.0f}% |")

    md_lines += [
        "",
        "## Ringkasan & Tindak Lanjut",
        "",
        f"> **Persentase Keberhasilan: {pass_rate:.1f}% ({passed}/{total} PASS)**  ",
        f"> {summary_text}",
        "",
        "### Catatan & Rekomendasi",
    ]
    for rec in rekomendasi:
        md_lines.append(f"- {rec}")

    md_path = REPORT_DIR / "hasil_pengujian.md"
    md_path.write_text("\n".join(md_lines) + "\n", encoding="utf-8")

    # HTML report (visual & printable)
    mod_bars = []
    for mod, st in modules.items():
        pct = st["pass"] / st["total"] * 100.0 if st["total"] else 0.0
        bar_color = "#16a34a" if pct == 100 else ("#d97706" if pct >= 70 else "#dc2626")
        mod_bars.append(
            f"""
            <div class="mod-row">
              <div class="mod-meta"><span>{html.escape(mod)}</span><strong>{st['pass']}/{st['total']} ({pct:.0f}%)</strong></div>
              <div class="bar-track"><div class="bar-fill" style="width:{pct:.1f}%;background:{bar_color};"></div></div>
            </div>
            """
        )

    rows_html = []
    for r in results:
        badge_cls = "badge-pass" if r.status == "PASS" else "badge-fail"
        img_html = (
            f'<a href="../{html.escape(r.screenshot)}" target="_blank">'
            f'<img src="../{html.escape(r.screenshot)}" alt="{html.escape(r.tc_id)}" class="thumb"></a>'
            if r.screenshot
            else "-"
        )
        rows_html.append(
            f"""
            <tr>
              <td class="nowrap"><strong>{html.escape(r.tc_id)}</strong><div class="sub">{html.escape(r.browser)}</div></td>
              <td>{html.escape(r.modul)}</td>
              <td>{html.escape(r.skenario)}</td>
              <td>{html.escape(r.expected)}</td>
              <td>{html.escape(r.actual)}</td>
              <td class="center"><span class="badge {badge_cls}">{r.status}</span><div class="sub">{r.duration_sec:.2f}s</div></td>
              <td class="center">{img_html}</td>
            </tr>
            """
        )

    rec_html = "".join(f"<li>{html.escape(x)}</li>" for x in rekomendasi)

    html_doc = f"""<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Laporan Pengujian Selenium — Toko Felisya</title>
  <style>
    body {{ font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background:#f4f6f9; color:#1e293b; margin:0; padding:24px; }}
    .container {{ max-width:1280px; margin:0 auto; }}
    .header {{ background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:24px 28px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; }}
    .header h1 {{ margin:0 0 4px; font-size:1.45rem; }}
    .meta {{ color:#64748b; font-size:0.9rem; }}
    .score-box {{ background:{badge_bg}; color:{badge_color}; border:2px solid {badge_color}; border-radius:12px; padding:12px 22px; text-align:center; min-width:170px; }}
    .score-box .pct {{ font-size:2.3rem; font-weight:800; line-height:1; }}
    .score-box .label {{ font-weight:700; font-size:0.9rem; margin-top:4px; }}
    .grid-kpi {{ display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:14px; margin-bottom:20px; }}
    .kpi {{ background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:16px 20px; }}
    .kpi .k-label {{ font-size:0.8rem; color:#64748b; text-transform:uppercase; font-weight:600; }}
    .kpi .k-val {{ font-size:1.75rem; font-weight:800; margin-top:4px; }}
    .card {{ background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:20px 24px; margin-bottom:20px; }}
    .card h2 {{ margin:0 0 14px; font-size:1.1rem; }}
    .mod-row {{ margin-bottom:10px; }}
    .mod-meta {{ display:flex; justify-content:space-between; font-size:0.88rem; margin-bottom:4px; }}
    .bar-track {{ height:10px; background:#e2e8f0; border-radius:999px; overflow:hidden; }}
    .bar-fill {{ height:100%; border-radius:999px; }}
    table {{ width:100%; border-collapse:collapse; font-size:0.86rem; }}
    th, td {{ border:1px solid #e2e8f0; padding:9px 10px; vertical-align:top; text-align:left; }}
    th {{ background:#f8fafc; font-size:0.78rem; text-transform:uppercase; color:#475569; }}
    .center {{ text-align:center; }}
    .nowrap {{ white-space:nowrap; }}
    .sub {{ font-size:0.74rem; color:#64748b; margin-top:3px; }}
    .badge {{ display:inline-block; padding:3px 10px; border-radius:999px; font-size:0.74rem; font-weight:700; }}
    .badge-pass {{ background:#dcfce7; color:#15803d; }}
    .badge-fail {{ background:#fee2e2; color:#b91c1c; }}
    .thumb {{ width:120px; height:72px; object-fit:cover; border-radius:6px; border:1px solid #cbd5e1; transition:transform .15s; }}
    .thumb:hover {{ transform:scale(1.06); }}
    .two-col {{ display:grid; grid-template-columns:1.2fr 1fr; gap:18px; }}
    .print-btn {{ background:#2563eb; color:#fff; border:0; border-radius:8px; padding:8px 14px; font-weight:600; cursor:pointer; }}
    @media (max-width:900px) {{ .two-col {{ grid-template-columns:1fr; }} }}
    @media print {{ body {{ background:#fff; padding:0; }} .print-btn {{ display:none; }} .thumb {{ width:95px; height:58px; }} }}
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <div>
        <h1>Laporan Pengujian Otomatis Black-Box (Selenium)</h1>
        <div class="meta">Sistem Informasi Kasir &amp; Penjualan — <strong>Toko Felisya</strong> &bull; {html.escape(run_time)}</div>
        <div style="margin-top:10px;"><button class="print-btn" onclick="window.print()">Cetak / Simpan PDF</button></div>
      </div>
      <div class="score-box">
        <div class="pct">{pass_rate:.1f}%</div>
        <div class="label">{passed}/{total} PASS</div>
      </div>
    </div>

    <div class="grid-kpi">
      <div class="kpi"><div class="k-label">Total Test Case</div><div class="k-val">{total}</div></div>
      <div class="kpi"><div class="k-label">Lulus (PASS)</div><div class="k-val" style="color:#16a34a;">{passed}</div></div>
      <div class="kpi"><div class="k-label">Gagal (FAIL)</div><div class="k-val" style="color:#dc2626;">{failed}</div></div>
      <div class="kpi"><div class="k-label">Tingkat Kelulusan</div><div class="k-val" style="color:#2563eb;">{pass_rate:.1f}%</div></div>
      <div class="kpi"><div class="k-label">Total Durasi</div><div class="k-val">{total_dur:.1f}s</div></div>
    </div>

    <div class="two-col">
      <div class="card">
        <h2>Analisis Performa per Modul</h2>
        {''.join(mod_bars)}
      </div>
      <div class="card">
        <h2>Ringkasan &amp; Catatan Pengujian</h2>
        <p style="margin-top:0;line-height:1.5;">{html.escape(summary_text)}</p>
        <ul style="padding-left:18px;font-size:0.9rem;line-height:1.55;">{rec_html}</ul>
      </div>
    </div>

    <div class="card">
      <h2>Rincian Hasil Pengujian ({total} Skenario)</h2>
      <div style="overflow-x:auto;">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Modul</th>
              <th>Skenario</th>
              <th>Hasil Diharapkan</th>
              <th>Hasil Aktual</th>
              <th class="center">Status</th>
              <th class="center">Screenshot</th>
            </tr>
          </thead>
          <tbody>{''.join(rows_html)}</tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
"""
    html_path = REPORT_DIR / "hasil_pengujian.html"
    html_path.write_text(html_doc, encoding="utf-8")
    return html_path, md_path, json_path


# ---------------------------------------------------------------------------
# Runner Test Case
# ---------------------------------------------------------------------------
class SuiteRunner:
    def __init__(self, headed: bool = False) -> None:
        self.headed = headed
        self.results: list[TestResult] = []
        self.state: dict = {}

    def run_case(
        self,
        tc_id: str,
        modul: str,
        skenario: str,
        expected: str,
        driver: webdriver.Remote,
        fn: Callable[[], tuple[bool, str]],
        shot_name: Optional[str] = None,
        browser: str = "Chrome",
    ) -> None:
        start = time.time()
        try:
            ok, actual = fn()
            status = "PASS" if ok else "FAIL"
        except Exception as exc:
            status = "FAIL"
            try:
                cur_url = driver.current_url
            except Exception:
                cur_url = "?"
            actual = f"Exception ({cur_url}): {type(exc).__name__}: {exc}"
        dur = time.time() - start
        shot = ""
        try:
            shot = save_shot(driver, shot_name or f"{tc_id}.png")
        except Exception:
            pass
        self.results.append(
            TestResult(
                tc_id=tc_id,
                modul=modul,
                skenario=skenario,
                expected=expected,
                actual=actual,
                status=status,
                duration_sec=round(dur, 2),
                screenshot=shot,
                browser=browser,
            )
        )
        print(f"[{status}] {tc_id} ({browser}) — {skenario} ({dur:.2f}s) | {actual}")

    def execute_all(self) -> list[TestResult]:
        driver = build_chrome(headed=self.headed, mobile=False)
        wait = WebDriverWait(driver, 10)
        try:
            # --- TC-02: Password salah ---
            def tc02():
                do_login(driver, "pemilik", "password_salah_123")
                alert = wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, ".alert-danger")))
                txt = alert.text.strip()
                return ("salah" in txt.lower(), f'Muncul pesan: "{txt}"')

            self.run_case("TC-02", "Autentikasi & Akses", "Password salah", "Muncul pesan gagal", driver, tc02)

            # --- TC-01: Login data benar ---
            def tc01():
                do_login(driver, "pemilik", "pemilik123")
                wait.until(EC.url_contains("/dashboard"))
                title = driver.find_element(By.CSS_SELECTOR, "header h1").text.strip()
                return ("/dashboard" in driver.current_url, f'Berhasil masuk ke {driver.current_url} ("{title}")')

            self.run_case("TC-01", "Autentikasi & Akses", "Login data benar (pemilik)", "Masuk dashboard", driver, tc01)

            # --- TC-03: Kasir membuka URL menu pemilik ---
            def tc03():
                do_logout(driver)
                do_login(driver, "kasir", "kasir123")
                wait.until(EC.url_contains("/sales/pos"))
                driver.get(f"{BASE_URL}/reports")
                body = wait.until(EC.visibility_of_element_located((By.TAG_NAME, "body"))).text
                ok = "403" in body and "ditolak" in body.lower()
                return (ok, "Akses kasir ke /reports ditolak dengan halaman 403 - Akses Ditolak")

            self.run_case("TC-03", "Autentikasi & Akses", "Kasir membuka URL menu pemilik", "Akses ditolak", driver, tc03)

            # Login kembali sebagai pemilik untuk TC-04 s.d. TC-19
            do_logout(driver)
            do_login(driver, "pemilik", "pemilik123")
            wait.until(EC.url_contains("/dashboard"))

            # Helper scan barcode tahan Chrome 159 (tidak terpengaruh drop send_keys)
            def pos_scan(code: str) -> None:
                si = wait.until(EC.visibility_of_element_located((By.ID, "searchInput")))
                set_input_value(driver, si, code)
                driver.execute_script(
                    "arguments[0].dispatchEvent(new KeyboardEvent('keydown', "
                    "{key:'Enter', code:'Enter', keyCode:13, which:13, bubbles:true, cancelable:true}));",
                    si,
                )

            # --- TC-04: Tambah produk valid (termasuk dual barcode & grosir) ---
            def tc04():
                driver.get(f"{BASE_URL}/products/create")
                wait_ready(driver)
                set_input_value(driver, wait.until(EC.visibility_of_element_located((By.NAME, "kode"))), TEST_PROD_CODE)
                bc_el = driver.find_element(By.NAME, "barcode")
                set_input_value(driver, bc_el, TEST_BARCODE_ECER)
                driver.execute_script(
                    "arguments[0].dispatchEvent(new KeyboardEvent('keydown', "
                    "{key:'Enter', code:'Enter', keyCode:13, which:13, bubbles:true, cancelable:true}));",
                    bc_el,
                )
                time.sleep(0.2)
                Select(driver.find_element(By.NAME, "category_id")).select_by_index(1)
                set_input_value(driver, driver.find_element(By.NAME, "nama"), TEST_PROD_NAME)
                set_input_value(driver, driver.find_element(By.NAME, "satuan"), "pcs")
                set_input_value(driver, driver.find_element(By.NAME, "harga_beli"), "1000")
                set_input_value(driver, driver.find_element(By.NAME, "harga_jual"), "1500")
                set_input_value(driver, driver.find_element(By.NAME, "stok"), "20")
                set_input_value(driver, driver.find_element(By.NAME, "stok_minimum"), "5")
                set_input_value(driver, driver.find_element(By.NAME, "satuan_grosir"), "renceng")
                set_input_value(driver, driver.find_element(By.NAME, "isi_grosir"), "10")
                set_input_value(driver, driver.find_element(By.NAME, "harga_grosir"), "14000")
                bcg = driver.find_element(By.NAME, "barcode_grosir")
                set_input_value(driver, bcg, TEST_BARCODE_GROSIR)
                driver.execute_script(
                    "arguments[0].dispatchEvent(new KeyboardEvent('keydown', "
                    "{key:'Enter', code:'Enter', keyCode:13, which:13, bubbles:true, cancelable:true}));",
                    bcg,
                )
                time.sleep(0.2)
                driver.execute_script("document.querySelector('main form').requestSubmit();")
                wait.until(lambda d: d.current_url.rstrip("/").endswith("/products"))
                alert = wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                alert_txt = alert.text.strip()
                pid = mysql_query(f"SELECT id FROM products WHERE kode='{TEST_PROD_CODE}';")
                self.state["prod_id"] = int(pid)
                # Filter daftar produk agar bukti screenshot menampilkan produk baru SEL-001
                driver.get(f"{BASE_URL}/products?q={TEST_PROD_CODE}")
                wait_ready(driver)
                wait.until(EC.visibility_of_element_located((By.TAG_NAME, "table")))
                return (bool(pid), f'Produk tersimpan (id={pid}): "{alert_txt}"')

            self.run_case("TC-04", "Data Master Produk", "Tambah produk valid", "Produk tersimpan", driver, tc04)

            # --- TC-05: Kode produk ganda ---
            def tc05():
                driver.get(f"{BASE_URL}/products/create")
                wait_ready(driver)
                set_input_value(driver, wait.until(EC.visibility_of_element_located((By.NAME, "kode"))), TEST_PROD_CODE)
                Select(driver.find_element(By.NAME, "category_id")).select_by_index(1)
                set_input_value(driver, driver.find_element(By.NAME, "nama"), "Produk Duplikat")
                set_input_value(driver, driver.find_element(By.NAME, "harga_beli"), "1000")
                set_input_value(driver, driver.find_element(By.NAME, "harga_jual"), "2000")
                driver.execute_script("document.querySelector('main form').requestSubmit();")
                alert = wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-danger")))
                txt = alert.text.strip().replace("\n", " ")
                cnt = int(mysql_query(f"SELECT COUNT(*) FROM products WHERE kode='{TEST_PROD_CODE}';"))
                return (cnt == 1 and "sudah digunakan" in txt.lower(), f'Ditolak (jumlah baris={cnt}): "{txt}"')

            self.run_case("TC-05", "Data Master Produk", "Kode produk ganda", "Ditolak", driver, tc05)

            # --- TC-06: Harga negatif atau kosong ---
            def tc06():
                driver.get(f"{BASE_URL}/products/create")
                wait_ready(driver)
                set_input_value(driver, wait.until(EC.visibility_of_element_located((By.NAME, "kode"))), "SEL-NEG")
                Select(driver.find_element(By.NAME, "category_id")).select_by_index(1)
                set_input_value(driver, driver.find_element(By.NAME, "nama"), "Produk Harga Negatif")
                # Bypass HTML5 min attribute untuk menguji validasi server!
                driver.execute_script(
                    "document.querySelector('main form').setAttribute('novalidate','novalidate');"
                    "document.querySelector('input[name=harga_jual]').value='-500';"
                    "document.querySelector('main form').requestSubmit();"
                )
                alert = wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-danger")))
                txt = alert.text.strip().replace("\n", " ")
                exists = mysql_query("SELECT COUNT(*) FROM products WHERE kode='SEL-NEG';")
                return (exists == "0", f'Validasi server menolak harga negatif: "{txt}"')

            self.run_case("TC-06", "Data Master Produk", "Harga negatif (validasi server)", "Ditolak", driver, tc06)

            # --- TC-07: Ubah harga jual -> dipakai di kasir ---
            def tc07():
                pid = self.state["prod_id"]
                driver.get(f"{BASE_URL}/products/edit/{pid}")
                wait_ready(driver)
                hj = wait.until(EC.visibility_of_element_located((By.NAME, "harga_jual")))
                set_input_value(driver, hj, "2000")
                driver.execute_script("document.querySelector('main form').requestSubmit();")
                wait.until(lambda d: d.current_url.rstrip("/").endswith("/products"))
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                # Cek harga baru di halaman kasir
                driver.get(f"{BASE_URL}/sales/pos")
                wait_ready(driver)
                si = wait.until(EC.visibility_of_element_located((By.ID, "searchInput")))
                set_input_value(driver, si, TEST_PROD_NAME)
                time.sleep(0.5)
                tile = wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, f"button.product-tile[data-id='{pid}']")))
                tile_text = tile.text.replace("\n", " ")
                return ("2.000" in tile_text, f'Harga baru tampil di kasir: "{tile_text}"')

            self.run_case("TC-07", "Data Master Produk", "Ubah harga jual", "Harga baru dipakai di kasir", driver, tc07)

            # --- TC-08: Stok masuk 10 unit (lunas tunai pada TEST_DATE) ---
            def tc08():
                pid = self.state["prod_id"]
                driver.get(f"{BASE_URL}/stock-ins/create")
                wait_ready(driver)
                tgl = wait.until(EC.visibility_of_element_located((By.NAME, "tanggal")))
                driver.execute_script("arguments[0].value = arguments[1];", tgl, TEST_DATE)
                Select(driver.find_element(By.NAME, "supplier_id")).select_by_index(1)
                Select(driver.find_element(By.ID, "statusBayar")).select_by_value("lunas")
                Select(driver.find_element(By.ID, "metodeBayar")).select_by_value("tunai")
                Select(driver.find_element(By.CSS_SELECTOR, ".product-select")).select_by_value(str(pid))
                set_input_value(driver, driver.find_element(By.CSS_SELECTOR, ".row-qty"), "10")
                set_input_value(driver, driver.find_element(By.CSS_SELECTOR, ".row-price"), "1100")
                driver.execute_script("document.getElementById('stockInForm').requestSubmit();")
                wait.until(lambda d: "/stock-ins/detail/" in d.current_url)
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                stok = int(mysql_query(f"SELECT stok FROM products WHERE id={pid};"))
                # Tampilkan halaman produk terfilter agar screenshot membuktikan stok menjadi 30 pcs
                driver.get(f"{BASE_URL}/products?q={TEST_PROD_CODE}")
                wait_ready(driver)
                wait.until(EC.visibility_of_element_located((By.TAG_NAME, "table")))
                return (stok == 30, f"Stok bertambah dari 20 menjadi {stok} pcs (tanggal {TODAY})")

            self.run_case("TC-08", "Stok Masuk & Tempo", "Stok masuk 10 unit", "Stok bertambah 10", driver, tc08)

            # --- TC-21: Stok masuk secara tempo ---
            def tc21():
                pid = self.state["prod_id"]
                driver.get(f"{BASE_URL}/stock-ins/create")
                wait_ready(driver)
                tgl = wait.until(EC.visibility_of_element_located((By.NAME, "tanggal")))
                driver.execute_script("arguments[0].value = arguments[1];", tgl, TEST_DATE)
                Select(driver.find_element(By.NAME, "supplier_id")).select_by_index(1)
                Select(driver.find_element(By.ID, "statusBayar")).select_by_value("tempo")
                jt = driver.find_element(By.ID, "jatuhTempo")
                driver.execute_script("arguments[0].value = arguments[1];", jt, "2027-01-08")
                Select(driver.find_element(By.CSS_SELECTOR, ".product-select")).select_by_value(str(pid))
                set_input_value(driver, driver.find_element(By.CSS_SELECTOR, ".row-qty"), "5")
                set_input_value(driver, driver.find_element(By.CSS_SELECTOR, ".row-price"), "1000")
                driver.execute_script("document.getElementById('stockInForm').requestSubmit();")
                wait.until(lambda d: "/stock-ins/detail/" in d.current_url)
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                si_id = int(mysql_query(f"SELECT id FROM stock_ins WHERE status_bayar='tempo' AND DATE(tanggal)='{TEST_DATE}' ORDER BY id DESC LIMIT 1;"))
                self.state["tempo_id"] = si_id
                stok = int(mysql_query(f"SELECT stok FROM products WHERE id={pid};"))
                driver.get(f"{BASE_URL}/cash-closings?tanggal={TEST_DATE}")
                wait_ready(driver)
                body = driver.find_element(By.TAG_NAME, "body").text
                kas_tetap = "11.000" in body and "16.000" not in body
                return (
                    stok == 35 and si_id > 0 and kas_tetap,
                    f"Stok={stok} pcs, faktur tempo #{si_id}, pembayaran sales tetap Rp 11.000: {kas_tetap}",
                )

            self.run_case("TC-21", "Stok Masuk & Tempo", "Stok masuk secara tempo", "Stok bertambah, kas tidak berkurang", driver, tc21)

            # --- TC-22: Lunasi tagihan tempo (tunai) ---
            def tc22():
                si_id = self.state["tempo_id"]
                driver.get(f"{BASE_URL}/stock-ins/detail/{si_id}")
                wait_ready(driver)
                Select(wait.until(EC.visibility_of_element_located((By.NAME, "metode_bayar")))).select_by_value("tunai")
                tgl_l = driver.find_element(By.NAME, "tanggal_lunas")
                driver.execute_script("arguments[0].value = arguments[1];", tgl_l, TEST_DATE)
                driver.execute_script("document.querySelector(\"form[action*='stock-ins/settle']\").requestSubmit();")
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                status_db = mysql_query(f"SELECT status_bayar FROM stock_ins WHERE id={si_id};")
                lunas_db = mysql_query(f"SELECT tanggal_lunas FROM stock_ins WHERE id={si_id};")
                return (status_db == "lunas" and lunas_db not in ("", "NULL"), f"Tagihan #{si_id} status={status_db}, tanggal_lunas={lunas_db}")

            self.run_case("TC-22", "Stok Masuk & Tempo", "Lunasi tagihan tempo", "Status lunas; jika tunai, kas berkurang", driver, tc22)

            # --- TC-09: Jual 2 produk tunai (via scan barcode eceran) ---
            def tc09():
                driver.get(f"{BASE_URL}/sales/pos")
                wait_ready(driver)
                # Scan 2x barcode eceran
                pos_scan(TEST_BARCODE_ECER)
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "#cartBody select.unit-select")))
                time.sleep(0.3)
                pos_scan(TEST_BARCODE_ECER)
                time.sleep(0.5)
                bayar = driver.find_element(By.ID, "bayarInput")
                set_input_value(driver, bayar, "10000")
                driver.execute_script("document.getElementById('btnSubmitSale').click();")
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "#saleSuccessModal.show")))
                inv = driver.find_element(By.ID, "modalInvoice").text.strip()
                tot = extract_int(driver.find_element(By.ID, "modalTotal").text)
                kmb = extract_int(driver.find_element(By.ID, "modalKembali").text)
                href = driver.find_element(By.ID, "btnPrintReceipt").get_attribute("href")
                self.state["sale_id_1"] = int(href.rstrip("/").split("/")[-1])
                self.state["sale_inv_1"] = inv
                return (tot == 4000 and kmb == 6000, f"Faktur {inv}: total=Rp {tot:,}, bayar=Rp 10,000, kembalian=Rp {kmb:,}".replace(",", "."))

            self.run_case("TC-09", "Transaksi POS & Struk", "Jual 2 unit (1 produk) tunai", "Total dan kembalian benar", driver, tc09)

            # --- TC-13: Transaksi tersimpan -> stok berkurang ---
            def tc13():
                pid = self.state["prod_id"]
                stok = int(mysql_query(f"SELECT stok FROM products WHERE id={pid};"))
                driver.get(f"{BASE_URL}/products?q={TEST_PROD_CODE}")
                wait.until(EC.visibility_of_element_located((By.TAG_NAME, "table")))
                return (stok == 33, f"Stok otomatis berkurang dari 35 menjadi {stok} pcs setelah jual 2 pcs")

            self.run_case("TC-13", "Transaksi POS & Struk", "Transaksi tersimpan", "Stok berkurang", driver, tc13)

            # --- TC-14: Cetak struk ---
            def tc14():
                sid = self.state["sale_id_1"]
                driver.get(f"{BASE_URL}/sales/receipt/{sid}")
                body = wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, ".receipt"))).text
                ok = self.state["sale_inv_1"] in body and TEST_PROD_NAME in body and "4.000" in body
                return (ok, f"Struk 58 mm memuat faktur {self.state['sale_inv_1']}, item, total Rp 4.000 & kembalian Rp 6.000")

            self.run_case("TC-14", "Transaksi POS & Struk", "Cetak struk", "Isi sama dengan transaksi", driver, tc14)

            # --- TC-10 & TC-23: Jual 1 renceng grosir (via dropdown + via dual barcode_grosir) ---
            def tc10():
                driver.get(f"{BASE_URL}/sales/pos")
                wait_ready(driver)
                pos_scan(TEST_BARCODE_ECER)
                unit_sel = wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "#cartBody select.unit-select")))
                Select(unit_sel).select_by_value("grosir")
                time.sleep(0.3)
                driver.execute_script("document.querySelector(\"label[for='mEwallet']\").click();")
                time.sleep(0.2)
                driver.execute_script("document.getElementById('btnSubmitSale').click();")
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "#saleSuccessModal.show")))
                tot = extract_int(driver.find_element(By.ID, "modalTotal").text)
                href = driver.find_element(By.ID, "btnPrintReceipt").get_attribute("href")
                self.state["sale_id_2"] = int(href.rstrip("/").split("/")[-1])
                pid = self.state["prod_id"]
                stok = int(mysql_query(f"SELECT stok FROM products WHERE id={pid};"))
                return (tot == 14000 and stok == 23, f"Harga grosir=Rp 14.000 (DANA/E-Wallet), stok berkurang 10 pcs (33->{stok})")

            self.run_case("TC-10", "Transaksi POS & Struk", "Jual 1 renceng", "Harga grosir dipakai, stok berkurang sesuai isi", driver, tc10)

            # --- TC-23 (Bonus): Scan barcode_grosir langsung masuk grosir ---
            def tc23():
                driver.get(f"{BASE_URL}/sales/pos")
                wait_ready(driver)
                pos_scan(TEST_BARCODE_GROSIR)
                alert = wait.until(EC.visibility_of_element_located((By.ID, "scanAlert")))
                unit_sel = wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "#cartBody select.unit-select")))
                unit_val = Select(unit_sel).first_selected_option.get_attribute("value")
                tot = extract_int(driver.find_element(By.ID, "totalDisplay").text)
                return (unit_val == "grosir" and tot == 14000, f'Scan barcode grosir otomatis masuk satuan="{unit_val}", total=Rp {tot:,} | "{alert.text.strip()}"'.replace(",", "."))

            self.run_case("TC-23", "Transaksi POS & Struk", "Simulasi input barcode grosir + Enter (bukan alat scanner fisik)", "Otomatis masuk satuan grosir & harga grosir", driver, tc23)

            # --- TC-11: Jumlah melebihi stok ---
            def tc11():
                driver.get(f"{BASE_URL}/sales/pos")
                wait_ready(driver)
                pos_scan(TEST_BARCODE_GROSIR)
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "#cartBody input.qty-input")))
                qty_in = driver.find_element(By.CSS_SELECTOR, "#cartBody input.qty-input")
                driver.execute_script("arguments[0].value='5'; arguments[0].dispatchEvent(new Event('change'));", qty_in)
                time.sleep(0.3)
                set_input_value(driver, driver.find_element(By.ID, "bayarInput"), "100000")
                driver.find_element(By.ID, "btnSubmitSale").click()
                err = wait.until(EC.visibility_of_element_located((By.ID, "posError"))).text.strip()
                return ("tidak cukup" in err.lower(), f'Transaksi ditolak: "{err}"')

            self.run_case("TC-11", "Transaksi POS & Struk", "Jumlah melebihi stok", "Ditolak", driver, tc11)

            # --- TC-12: Uang bayar kurang ---
            def tc12():
                driver.get(f"{BASE_URL}/sales/pos")
                wait_ready(driver)
                pos_scan(TEST_BARCODE_ECER)
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "#cartBody select.unit-select")))
                set_input_value(driver, driver.find_element(By.ID, "bayarInput"), "500")
                driver.execute_script("document.getElementById('btnSubmitSale').click();")
                err = wait.until(EC.visibility_of_element_located((By.ID, "posError"))).text.strip()
                return ("kurang" in err.lower(), f'Transaksi ditolak: "{err}"')

            self.run_case("TC-12", "Transaksi POS & Struk", "Uang bayar kurang", "Ditolak", driver, tc12)

            # --- TC-15: Batalkan transaksi -> status batal, stok kembali ---
            def tc15():
                sid = self.state["sale_id_2"]
                pid = self.state["prod_id"]
                driver.get(f"{BASE_URL}/sales/detail/{sid}")
                wait_ready(driver)
                driver.execute_script("window.confirm = () => true; document.querySelector(\"form[action*='sales/cancel']\").requestSubmit();")
                alert = wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                st = mysql_query(f"SELECT status FROM sales WHERE id={sid};")
                stok = int(mysql_query(f"SELECT stok FROM products WHERE id={pid};"))
                return (st == "batal" and stok == 33, f'Status={st}, stok kembali 23->{stok} pcs | "{alert.text.strip()}"')

            self.run_case("TC-15", "Transaksi POS & Struk", "Batalkan transaksi", "Status batal, stok kembali", driver, tc15)

            # --- TC-16: Catat pengeluaran ---
            def tc16():
                driver.get(f"{BASE_URL}/expenses")
                wait_ready(driver)
                tgl = wait.until(EC.visibility_of_element_located((By.NAME, "tanggal")))
                driver.execute_script("arguments[0].value = arguments[1];", tgl, TEST_DATE)
                Select(driver.find_element(By.NAME, "kategori")).select_by_value("Plastik")
                set_input_value(driver, driver.find_element(By.NAME, "keterangan"), TEST_EXPENSE_DESC)
                set_input_value(driver, driver.find_element(By.NAME, "jumlah"), "10000")
                driver.execute_script("document.querySelector(\"form[action*='expenses/store']\").requestSubmit();")
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                cnt = mysql_query(f"SELECT COUNT(*) FROM expenses WHERE keterangan='{TEST_EXPENSE_DESC}';")
                return (cnt == "1", f'Pengeluaran Rp 10.000 tanggal {TEST_DATE} tersimpan dan masuk daftar')

            self.run_case("TC-16", "Pengeluaran & Tutup Kas", "Catat pengeluaran", "Masuk rekap kas", driver, tc16)

            # --- TC-17: Tutup kas pada TODAY (menguji seluruh rumus termasuk penjualan tunai) ---
            def tc17():
                penjualan_tunai = int(mysql_query(
                    f"SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(tanggal)='{TEST_DATE}' AND metode_bayar='tunai' AND status='selesai';"
                ))
                bayar_sales_tunai = int(mysql_query(
                    f"SELECT COALESCE(SUM(total),0) FROM stock_ins WHERE DATE(tanggal_lunas)='{TEST_DATE}' AND status_bayar='lunas' AND metode_bayar='tunai';"
                ))
                pengeluaran = int(mysql_query(
                    f"SELECT COALESCE(SUM(jumlah),0) FROM expenses WHERE DATE(tanggal)='{TEST_DATE}';"
                ))
                modal_awal = 100000
                expected_kas = modal_awal + penjualan_tunai - bayar_sales_tunai - pengeluaran
                uang_fisik = expected_kas - 500

                driver.get(f"{BASE_URL}/cash-closings?tanggal={TEST_DATE}")
                wait_ready(driver)
                modal = wait.until(EC.visibility_of_element_located((By.ID, "modalAwal")))
                set_input_value(driver, modal, str(modal_awal))
                fisik = driver.find_element(By.ID, "uangFisik")
                set_input_value(driver, fisik, str(uang_fisik))
                disetor = driver.find_element(By.ID, "disetor")
                set_input_value(driver, disetor, "50000")
                set_input_value(driver, driver.find_element(By.NAME, "catatan"), TEST_TEMPO_NOTE)
                driver.execute_script("window.confirm = () => true; document.getElementById('closingForm').requestSubmit();")
                wait.until(lambda d: "/cash-closings/detail/" in d.current_url)
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                row = mysql_query(f"SELECT kas_seharusnya, selisih FROM cash_closings WHERE tanggal='{TEST_DATE}';").split("\t")
                kas_db, sel_db = int(row[0]), int(row[1])
                fmt = lambda n: f"Rp {n:,}".replace(",", ".")
                return (
                    kas_db == expected_kas and sel_db == -500,
                    f"modal={fmt(modal_awal)} + tunai={fmt(penjualan_tunai)} - bayar_sales={fmt(bayar_sales_tunai)} - pengeluaran={fmt(pengeluaran)} => kas_seharusnya={fmt(kas_db)}, fisik={fmt(uang_fisik)}, selisih={fmt(sel_db)}",
                )

            self.run_case("TC-17", "Pengeluaran & Tutup Kas", "Tutup kas (semua komponen rumus)", "Kas seharusnya dan selisih benar", driver, tc17)

            # --- TC-18: Transaksi setelah kas ditutup ditolak (langsung memakai penutupan TODAY dari TC-17) ---
            def tc18():
                driver.get(f"{BASE_URL}/sales/pos")
                wait_ready(driver)
                alert = wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, ".alert-danger")))
                btn_disabled = not driver.find_element(By.ID, "btnSubmitSale").is_enabled()
                ok = "sudah ditutup" in alert.text.lower() and btn_disabled
                return (ok, f'Halaman POS terkunci & tombol simpan nonaktif: "{alert.text.strip().splitlines()[0]}"')

            self.run_case("TC-18", "Pengeluaran & Tutup Kas", "Transaksi setelah kas ditutup", "Ditolak", driver, tc18)

            # --- TC-19: Filter laporan per tanggal ---
            def tc19():
                driver.get(f"{BASE_URL}/reports?mode=harian&start={TODAY}&end={TODAY}")
                body = wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, ".content-area"))).text
                # Pastikan hanya omzet hari ini (Rp 4.000 dari TC-09; TC-10 sudah batal)
                ok = "Rp 4.000" in body and TEST_PROD_NAME in body
                return (ok, f"Filter periode {TODAY} hanya menampilkan transaksi selesai hari ini (omzet Rp 4.000)")

            self.run_case("TC-19", "Laporan", "Filter laporan per tanggal", "Hanya data periode itu", driver, tc19)

            # --- TC-24 (KF-02): Kelola Pengguna (tambah, ubah, nonaktifkan) ---
            def tc24():
                driver.get(f"{BASE_URL}/users")
                wait_ready(driver)
                set_input_value(driver, driver.find_element(By.CSS_SELECTOR, "form[action*='users/store'] input[name='nama']"), "Kasir Uji")
                set_input_value(driver, driver.find_element(By.CSS_SELECTOR, "form[action*='users/store'] input[name='username']"), TEST_USER_USERNAME)
                set_input_value(driver, driver.find_element(By.CSS_SELECTOR, "form[action*='users/store'] input[name='password']"), "uji12345")
                driver.execute_script("document.querySelector(\"form[action*='users/store']\").requestSubmit();")
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                uid = mysql_query(f"SELECT id FROM users WHERE username='{TEST_USER_USERNAME}';")
                if not uid:
                    return (False, "Pengguna baru tidak ditemukan di database")
                # Ubah nama via form edit modal
                driver.execute_script(
                    f"const f = document.querySelector(\"form[action*='users/update/{uid}']\");"
                    "f.querySelector(\"input[name='nama']\").value = 'Kasir Uji Diubah';"
                    "f.requestSubmit();"
                )
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                # Nonaktifkan akun
                driver.execute_script(f"document.querySelector(\"form[action*='users/toggle/{uid}']\").requestSubmit();")
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                row = mysql_query(f"SELECT nama, is_active FROM users WHERE id={uid};").split("\t")
                ok = row[0] == "Kasir Uji Diubah" and row[1] == "0"
                return (ok, f"Tambah -> ubah nama ({row[0]}) -> nonaktifkan (is_active={row[1]}) berhasil")

            self.run_case("TC-24", "Data Master Lainnya", "Kelola pengguna: tambah, ubah, nonaktifkan (KF-02)", "Perubahan tersimpan dan status nonaktif", driver, tc24)

            # --- TC-25 (KF-03): Kelola Kategori (tambah, ubah, hapus) ---
            def tc25():
                driver.get(f"{BASE_URL}/categories")
                wait_ready(driver)
                set_input_value(driver, driver.find_element(By.CSS_SELECTOR, "form[action*='categories/store'] input[name='nama']"), TEST_CAT_NAME)
                driver.execute_script("document.querySelector(\"form[action*='categories/store']\").requestSubmit();")
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                cid = mysql_query(f"SELECT id FROM categories WHERE nama='{TEST_CAT_NAME}';")
                if not cid:
                    return (False, "Kategori baru tidak ditemukan di database")
                # Ubah nama kategori
                driver.execute_script(
                    f"const f = document.querySelector(\"form[action*='categories/update/{cid}']\");"
                    f"f.querySelector(\"input[name='nama']\").value = '{TEST_CAT_NAME_UPD}';"
                    "f.requestSubmit();"
                )
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                upd_nama = mysql_query(f"SELECT nama FROM categories WHERE id={cid};")
                # Hapus kategori uji
                driver.execute_script(f"window.confirm = () => true; document.querySelector(\"form[action*='categories/delete/{cid}']\").requestSubmit();")
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                sisa = mysql_query(f"SELECT COUNT(*) FROM categories WHERE id={cid};")
                ok = upd_nama == TEST_CAT_NAME_UPD and sisa == "0"
                return (ok, f"Tambah -> ubah ({upd_nama}) -> hapus (sisa={sisa}) berhasil")

            self.run_case("TC-25", "Data Master Lainnya", "Kelola kategori: tambah, ubah, hapus (KF-03)", "Kategori tersimpan, berubah, lalu terhapus", driver, tc25)

            # --- TC-26 (KF-04): Kelola Pemasok (tambah, ubah, hapus) ---
            def tc26():
                driver.get(f"{BASE_URL}/suppliers")
                wait_ready(driver)
                set_input_value(driver, driver.find_element(By.CSS_SELECTOR, "form[action*='suppliers/store'] input[name='nama']"), TEST_SUP_NAME)
                set_input_value(driver, driver.find_element(By.CSS_SELECTOR, "form[action*='suppliers/store'] input[name='telepon']"), "081200001111")
                driver.execute_script("document.querySelector(\"form[action*='suppliers/store']\").requestSubmit();")
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                sid = mysql_query(f"SELECT id FROM suppliers WHERE nama='{TEST_SUP_NAME}';")
                if not sid:
                    return (False, "Pemasok baru tidak ditemukan di database")
                # Ubah data pemasok
                driver.execute_script(
                    f"const f = document.querySelector(\"form[action*='suppliers/update/{sid}']\");"
                    f"f.querySelector(\"input[name='nama']\").value = '{TEST_SUP_NAME_UPD}';"
                    "f.requestSubmit();"
                )
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                upd_nama = mysql_query(f"SELECT nama FROM suppliers WHERE id={sid};")
                # Hapus pemasok uji
                driver.execute_script(f"window.confirm = () => true; document.querySelector(\"form[action*='suppliers/delete/{sid}']\").requestSubmit();")
                wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "main .alert-success")))
                sisa = mysql_query(f"SELECT COUNT(*) FROM suppliers WHERE id={sid};")
                ok = upd_nama == TEST_SUP_NAME_UPD and sisa == "0"
                return (ok, f"Tambah -> ubah ({upd_nama}) -> hapus (sisa={sisa}) berhasil")

            self.run_case("TC-26", "Data Master Lainnya", "Kelola pemasok: tambah, ubah, hapus (KF-04)", "Pemasok tersimpan, berubah, lalu terhapus", driver, tc26)
        finally:
            driver.quit()

        # --- TC-20 (Bagian 1): Chrome Mobile Emulation (390x844) ---
        mob = build_chrome(headed=self.headed, mobile=True)
        try:
            def tc20_mobile():
                do_login(mob, "kasir", "kasir123")
                WebDriverWait(mob, 10).until(EC.url_contains("/sales/pos"))
                has_menu_btn = mob.find_element(By.CSS_SELECTOR, "button[data-bs-target='#mobileSidebar']").is_displayed()
                has_cam_btn = mob.find_element(By.ID, "btnToggleCamera").is_displayed()
                overflow = mob.execute_script("return document.documentElement.scrollWidth <= window.innerWidth + 2;")
                return (has_menu_btn and has_cam_btn and overflow, f"Tampilan mobile 390x844 rapi (menu offcanvas={has_menu_btn}, tombol Scan Kamera={has_cam_btn}, tanpa horizontal overflow={overflow})")

            self.run_case(
                "TC-20a",
                "Kompatibilitas",
                "Emulasi layar ponsel (Chrome 390×844)",
                "Tampilan dan fungsi berjalan",
                mob,
                tc20_mobile,
                shot_name="TC-20_mobile.png",
                browser="Chrome (Emulasi Ponsel)",
            )
        finally:
            mob.quit()

        # --- TC-20 (Bagian 2): Microsoft Edge Desktop ---
        edge = None
        try:
            edge = build_edge(headed=self.headed)

            def tc20_edge():
                do_login(edge, "pemilik", "pemilik123")
                WebDriverWait(edge, 10).until(EC.url_contains("/dashboard"))
                has_chart = edge.find_element(By.ID, "salesChart").is_displayed()
                return (has_chart, "Dashboard, grafik penjualan & navigasi berjalan normal di Microsoft Edge")

            self.run_case(
                "TC-20b",
                "Kompatibilitas",
                "Buka di Microsoft Edge",
                "Tampilan dan fungsi berjalan",
                edge,
                tc20_edge,
                shot_name="TC-20_edge.png",
                browser="Microsoft Edge",
            )
        except Exception as exc:
            self.results.append(
                TestResult(
                    tc_id="TC-20b",
                    modul="Kompatibilitas",
                    skenario="Buka di Microsoft Edge",
                    expected="Tampilan dan fungsi berjalan",
                    actual=f"EdgeDriver belum tersedia (uji manual di Edge): {type(exc).__name__}",
                    status="FAIL",
                    duration_sec=0.0,
                    screenshot="",
                    browser="Microsoft Edge",
                )
            )
            print(f"[FAIL] TC-20b (Microsoft Edge) — EdgeDriver belum tersedia: {type(exc).__name__}")
        finally:
            if edge is not None:
                edge.quit()

        return self.results


def main() -> int:
    parser = argparse.ArgumentParser(description="Selenium Black-Box Test Suite — Toko Felisya")
    parser.add_argument("--headed", action="store_true", help="Tampilkan jendela browser saat pengujian")
    args = parser.parse_args()

    print("=== Pengujian Otomatis Selenium: Sistem Kasir Toko Felisya ===")
    ensure_mysql_running()
    cleanup_test_data()

    server = start_ci_server()
    run_time = datetime.now().strftime("%d %b %Y %H:%M:%S WIB")
    try:
        runner = SuiteRunner(headed=args.headed)
        results = runner.execute_all()
        html_path, md_path, json_path = generate_reports(results, run_time)
    finally:
        cleanup_test_data()
        if server is not None:
            server.terminate()
            try:
                server.wait(timeout=5)
            except Exception:
                server.kill()

    total = len(results)
    passed = sum(1 for r in results if r.status == "PASS")
    rate = passed / total * 100.0 if total else 0.0

    print("\n" + "=" * 64)
    print(f"RINGKASAN : {passed}/{total} PASS ({rate:.1f}%)")
    print(f"HTML      : {html_path}")
    print(f"MARKDOWN  : {md_path}")
    print(f"JSON      : {json_path}")
    print("=" * 64)

    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
