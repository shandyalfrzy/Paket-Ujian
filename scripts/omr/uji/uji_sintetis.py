#!/usr/bin/env python3
"""
Pembuat lembar uji sintetis dan penguji akurasi pembaca OMR (Tahap 1).

Alur:
1. Memakai lembar.pdf dan layout.json hasil ekspor `php artisan omr:contoh-lembar`.
2. Merender lembar.pdf ke PNG memakai `pdftoppm -png -r 200 -singlefile`.
3. Mengisi bulatan jawaban (termasuk beberapa kosong & ganda yang diketahui) dan
   nomor absen 2 digit secara acak namun deterministik (seed tetap).
4. Membuat variasi gangguan:
   - bersih (tanpa gangguan)
   - putar_kecil (+3.5 derajat)
   - miring_perspektif (trapesium / foto agak miring)
   - blur (Gaussian blur ringan)
   - bayangan (gradien gelap separuh halaman)
   - noise (derau sensor kamera)
   - terbalik_180 (lembar diputar 180 derajat)
   - gabungan (putar kecil + miring + bayangan + noise ringan)
   - uji_gagal_buram_parah (harus ditolak dengan E_BURAM / gagal jelas)
   - uji_gagal_tanpa_penanda (penanda sudut dihapus, harus ditolak E_PENANDA_TIDAK_LENGKAP)
5. Menjalankan `baca_lembar.py` pada setiap variasi dan melaporkan akurasi per variasi.

Pemakaian:
    python scripts/omr/uji/uji_sintetis.py [folder_kerja] [--seed 42] [--simpan-debug]
"""

from __future__ import annotations

import argparse
import json
import os
import random
import shutil
import subprocess
import sys
from pathlib import Path

import cv2
import numpy as np

ROOT_REPO = Path(__file__).resolve().parents[3]
SKRIP_BACA = ROOT_REPO / "scripts" / "omr" / "baca_lembar.py"


def cari_pdftoppm() -> str:
    exe = shutil.which("pdftoppm")
    if exe:
        return exe
    local_app = os.environ.get("LOCALAPPDATA", "")
    kandidat = [
        os.path.join(local_app, "Microsoft", "WinGet", "Links", "pdftoppm.exe"),
        r"C:\Program Files\poppler\Library\bin\pdftoppm.exe",
        r"C:\Program Files\poppler\bin\pdftoppm.exe",
        r"C:\poppler\Library\bin\pdftoppm.exe",
        r"C:\poppler\bin\pdftoppm.exe",
    ]
    for p in kandidat:
        if p and os.path.isfile(p):
            return p
    if local_app:
        winget_pkgs = Path(local_app) / "Microsoft" / "WinGet" / "Packages"
        if winget_pkgs.is_dir():
            for match in winget_pkgs.glob("oschwartz10612.Poppler*/**/pdftoppm.exe"):
                return str(match)
    raise FileNotFoundError(
        "pdftoppm tidak ditemukan di PATH. Pasang Poppler (lihat README.md) atau tambahkan bin poppler ke PATH."
    )


def render_pdf_ke_png(pdf_path: Path, png_prefix: Path, dpi: int = 200) -> Path:
    pdftoppm = cari_pdftoppm()
    cmd = [pdftoppm, "-png", "-r", str(dpi), "-singlefile", str(pdf_path), str(png_prefix)]
    res = subprocess.run(cmd, capture_output=True, text=True)
    if res.returncode != 0:
        raise RuntimeError(f"pdftoppm gagal ({res.returncode}): {res.stderr.strip()}")
    hasil = Path(f"{png_prefix}.png")
    if not hasil.is_file():
        raise RuntimeError(f"Berkas PNG tidak terbentuk: {hasil}")
    return hasil


def gambar_isi_bulatan(
    img_gray: np.ndarray,
    cx: float,
    cy: float,
    r: float,
    rng: random.Random,
    intensitas: int = 28,
) -> None:
    """Isi bulatan menyerupai arsiran pensil 2B/spidol (sedikit tidak sempurna di tepi)."""
    r_isi = max(2, int(round(r * 0.84)))
    cv2.circle(img_gray, (int(round(cx)), int(round(cy))), r_isi, intensitas, -1, cv2.LINE_AA)
    # Tambah tekstur halus supaya tidak terlalu polos seperti komputer
    for _ in range(4):
        ox = rng.uniform(-r * 0.15, r * 0.15)
        oy = rng.uniform(-r * 0.15, r * 0.15)
        cv2.circle(
            img_gray,
            (int(round(cx + ox)), int(round(cy + oy))),
            max(1, int(round(r_isi * 0.65))),
            max(10, intensitas + rng.randint(-10, 12)),
            -1,
            cv2.LINE_AA,
        )


def buat_lembar_terisi(
    base_gray: np.ndarray,
    layout: dict,
    seed: int = 42,
) -> tuple[np.ndarray, dict]:
    """Isi bulatan jawaban & no absen di atas gambar PNG hasil render PDF asli."""
    rng = random.Random(seed)
    img = base_gray.copy()
    h, w = img.shape[:2]
    sx = w / float(layout["page"]["width_mm"])
    sy = h / float(layout["page"]["height_mm"])

    # Kelompokkan bulatan per nomor
    per_nomor: dict[int, list[dict]] = {}
    for b in layout["answer_bubbles"]:
        per_nomor.setdefault(int(b["nomor"]), []).append(b)

    nomor_urut = sorted(per_nomor.keys())
    # Pilih 2 kosong, 2 ganda, dan 1 ragu (arsiran tipis) agar seluruh status teruji
    kosong_set = {nomor_urut[min(4, len(nomor_urut) - 1)], nomor_urut[min(14, len(nomor_urut) - 1)]} if len(nomor_urut) >= 15 else set()
    ganda_set = {nomor_urut[min(9, len(nomor_urut) - 1)], nomor_urut[min(19, len(nomor_urut) - 1)]} if len(nomor_urut) >= 20 else set()
    ragu_set = {nomor_urut[min(24, len(nomor_urut) - 1)]} if len(nomor_urut) >= 25 else set()

    kebenaran_jawaban: dict[str, dict] = {}
    for nomor in nomor_urut:
        opsi = per_nomor[nomor]
        if nomor in kosong_set:
            kebenaran_jawaban[str(nomor)] = {"huruf": None, "status": "kosong"}
            continue
        if nomor in ganda_set and len(opsi) >= 2:
            pilihan = rng.sample(opsi, 2)
            for b in pilihan:
                gambar_isi_bulatan(img, b["x"] * sx, b["y"] * sy, (b["diameter"] / 2.0) * sx, rng)
            kebenaran_jawaban[str(nomor)] = {"huruf": None, "status": "ganda"}
            continue
        if nomor in ragu_set:
            terpilih = rng.choice(opsi)
            # Arsiran tipis (di tengah rentang ambang ragu 0.15..0.30 di atas dasar)
            gambar_isi_bulatan(
                img,
                terpilih["x"] * sx,
                terpilih["y"] * sy,
                (terpilih["diameter"] / 2.0) * sx,
                rng,
                intensitas=162,
            )
            kebenaran_jawaban[str(nomor)] = {"huruf": terpilih["huruf"], "status": "ragu"}
            continue

        terpilih = rng.choice(opsi)
        gambar_isi_bulatan(
            img,
            terpilih["x"] * sx,
            terpilih["y"] * sy,
            (terpilih["diameter"] / 2.0) * sx,
            rng,
            intensitas=rng.randint(20, 48),
        )
        kebenaran_jawaban[str(nomor)] = {"huruf": terpilih["huruf"], "status": "ok"}

    # Isi nomor absen 2 digit (mis. 01..45)
    no_absen = rng.randint(1, 45)
    puluhan, satuan = no_absen // 10, no_absen % 10
    for b in layout["absen_bubbles"]:
        if (b["digit"] == 1 and b["nilai"] == puluhan) or (b["digit"] == 2 and b["nilai"] == satuan):
            gambar_isi_bulatan(img, b["x"] * sx, b["y"] * sy, (b["diameter"] / 2.0) * sx, rng, intensitas=28)

    kebenaran = {
        "jawaban": kebenaran_jawaban,
        "no_absen": no_absen,
    }
    return img, kebenaran


def beri_bingkai_meja(img: np.ndarray, pad_frac: float = 0.08, warna: int = 195) -> np.ndarray:
    """Tambah latar belakang di sekitar kertas agar simulasi foto dari kamera realistis."""
    h, w = img.shape[:2]
    px, py = int(w * pad_frac), int(h * pad_frac)
    return cv2.copyMakeBorder(img, py, py, px, px, cv2.BORDER_CONSTANT, value=warna)


def variasi_putar_kecil(img: np.ndarray, sudut: float = 3.5) -> np.ndarray:
    canvas = beri_bingkai_meja(img, 0.1, 200)
    h, w = canvas.shape[:2]
    m = cv2.getRotationMatrix2D((w / 2.0, h / 2.0), sudut, 0.96)
    return cv2.warpAffine(canvas, m, (w, h), flags=cv2.INTER_LINEAR, borderValue=200)


def variasi_miring_perspektif(img: np.ndarray) -> np.ndarray:
    canvas = beri_bingkai_meja(img, 0.12, 185)
    h, w = canvas.shape[:2]
    src = np.array([[0, 0], [w - 1, 0], [w - 1, h - 1], [0, h - 1]], dtype=np.float32)
    dst = np.array(
        [
            [w * 0.06, h * 0.04],
            [w * 0.93, h * 0.07],
            [w * 0.97, h * 0.95],
            [w * 0.02, h * 0.92],
        ],
        dtype=np.float32,
    )
    hmat = cv2.getPerspectiveTransform(src, dst)
    return cv2.warpPerspective(canvas, hmat, (w, h), flags=cv2.INTER_LINEAR, borderValue=185)


def variasi_blur(img: np.ndarray) -> np.ndarray:
    canvas = beri_bingkai_meja(img, 0.06, 210)
    return cv2.GaussianBlur(canvas, (7, 7), 1.6)


def variasi_bayangan(img: np.ndarray) -> np.ndarray:
    canvas = beri_bingkai_meja(img, 0.06, 200).astype(np.float32)
    h, w = canvas.shape[:2]
    yy, xx = np.mgrid[0:h, 0:w].astype(np.float32)
    # Gradien bayangan diagonal: sisi kanan bawah lebih gelap hingga 55% kecerahan
    grad = 1.0 - 0.45 * ((xx / w) * 0.65 + (yy / h) * 0.35)
    return np.clip(canvas * grad, 0, 255).astype(np.uint8)


def variasi_noise(img: np.ndarray, seed: int = 99) -> np.ndarray:
    canvas = beri_bingkai_meja(img, 0.06, 205).astype(np.float32)
    rng = np.random.default_rng(seed)
    noise = rng.normal(0.0, 14.0, canvas.shape)
    return np.clip(canvas + noise, 0, 255).astype(np.uint8)


def variasi_terbalik_180(img: np.ndarray) -> np.ndarray:
    canvas = beri_bingkai_meja(img, 0.08, 200)
    return cv2.rotate(canvas, cv2.ROTATE_180)


def variasi_gabungan(img: np.ndarray) -> np.ndarray:
    out = variasi_miring_perspektif(img)
    out = variasi_bayangan(out)
    rng = np.random.default_rng(123)
    out = np.clip(out.astype(np.float32) + rng.normal(0.0, 8.0, out.shape), 0, 255).astype(np.uint8)
    return cv2.GaussianBlur(out, (3, 3), 0.7)


def variasi_buram_parah(img: np.ndarray) -> np.ndarray:
    return cv2.GaussianBlur(img, (41, 41), 14.0)


def variasi_tanpa_penanda(img: np.ndarray, layout: dict) -> np.ndarray:
    out = img.copy()
    h, w = out.shape[:2]
    sx = w / float(layout["page"]["width_mm"])
    sy = h / float(layout["page"]["height_mm"])
    # Tutup 2 penanda sudut kanan dengan warna putih
    for nama in ("top_right", "bottom_right"):
        m = layout["corner_markers"][nama]
        x0 = max(0, int((m["x"] - 2) * sx))
        y0 = max(0, int((m["y"] - 2) * sy))
        x1 = min(w, int((m["x"] + m["size"] + 2) * sx))
        y1 = min(h, int((m["y"] + m["size"] + 2) * sy))
        out[y0:y1, x0:x1] = 255
    return out


def jalankan_pembaca(
    gambar_path: Path,
    layout_path: Path,
    hasil_path: Path,
    debug_path: Path | None,
) -> tuple[int, dict]:
    cmd = [sys.executable, str(SKRIP_BACA), str(gambar_path), str(layout_path), str(hasil_path)]
    if debug_path is not None:
        cmd.append(str(debug_path))
    res = subprocess.run(cmd, capture_output=True, text=True)
    if hasil_path.is_file():
        with open(hasil_path, "r", encoding="utf-8") as f:
            data = json.load(f)
    else:
        data = {"ok": False, "kode": "E_TANPA_KELUARAN", "pesan": res.stderr.strip()}
    return res.returncode, data


def evaluasi(hasil: dict, kebenaran: dict) -> dict:
    if not hasil.get("ok"):
        return {
            "ok": False,
            "kode": hasil.get("kode"),
            "pesan": hasil.get("pesan"),
            "benar_jawaban": 0,
            "total_jawaban": len(kebenaran["jawaban"]),
            "akurasi_persen": 0.0,
            "absen_cocok": False,
            "selisih": [],
        }

    benar = 0
    selisih = []
    total = len(kebenaran["jawaban"])
    for nomor, target in kebenaran["jawaban"].items():
        baca = hasil["jawaban"].get(nomor, {})
        cocok = baca.get("status") == target["status"] and baca.get("huruf") == target["huruf"]
        if cocok:
            benar += 1
        else:
            selisih.append(
                f"no.{nomor}: harap={target['status']}/{target['huruf']} dapat={baca.get('status')}/{baca.get('huruf')}"
            )

    absen_baca = hasil.get("no_absen", {}).get("angka")
    absen_cocok = absen_baca == kebenaran["no_absen"]
    return {
        "ok": True,
        "putaran": hasil.get("putaran_derajat"),
        "ketajaman": hasil.get("ketajaman"),
        "benar_jawaban": benar,
        "total_jawaban": total,
        "akurasi_persen": round((benar / max(total, 1)) * 100.0, 2),
        "absen_cocok": absen_cocok,
        "absen_baca": absen_baca,
        "absen_harap": kebenaran["no_absen"],
        "selisih": selisih,
    }


def main() -> int:
    ap = argparse.ArgumentParser(description="Uji sintetis pembaca OMR PaketUjian.")
    ap.add_argument("folder", nargs="?", default=str(ROOT_REPO / "storage" / "app" / "omr-uji"))
    ap.add_argument("--seed", type=int, default=42)
    ap.add_argument("--simpan-debug", action="store_true")
    args = ap.parse_args()

    folder = Path(args.folder).resolve()
    pdf_path = folder / "lembar.pdf"
    layout_path = folder / "layout.json"
    if not pdf_path.is_file() or not layout_path.is_file():
        sys.stderr.write(
            f"Berkas lembar.pdf / layout.json belum ada di {folder}.\n"
            f"Jalankan dulu: php artisan omr:contoh-lembar {folder}\n"
        )
        return 1

    with open(layout_path, "r", encoding="utf-8") as f:
        layout = json.load(f)

    png_kosong = render_pdf_ke_png(pdf_path, folder / "lembar_kosong", dpi=200)
    data = np.fromfile(str(png_kosong), dtype=np.uint8)
    base_gray = cv2.imdecode(data, cv2.IMREAD_GRAYSCALE)
    if base_gray is None:
        raise RuntimeError("Gagal memuat PNG hasil render PDF.")

    terisi, kebenaran = buat_lembar_terisi(base_gray, layout, seed=args.seed)

    variasi_positif = {
        "bersih": terisi,
        "putar_kecil": variasi_putar_kecil(terisi, 3.5),
        "miring_perspektif": variasi_miring_perspektif(terisi),
        "blur": variasi_blur(terisi),
        "bayangan": variasi_bayangan(terisi),
        "noise": variasi_noise(terisi),
        "terbalik_180": variasi_terbalik_180(terisi),
        "gabungan": variasi_gabungan(terisi),
    }

    variasi_negatif = {
        "gagal_buram_parah": (variasi_buram_parah(terisi), {"E_BURAM", "E_PENANDA_TIDAK_LENGKAP"}),
        "gagal_tanpa_penanda": (variasi_tanpa_penanda(terisi, layout), {"E_PENANDA_TIDAK_LENGKAP", "E_LURUS_TIDAK_WAJAR"}),
    }

    out_dir = folder / "hasil"
    out_dir.mkdir(parents=True, exist_ok=True)

    semua_lolos = True
    print(f"=== UJI SINTETIS OMR ({layout['jumlah_soal']} soal, absen={kebenaran['no_absen']:02d}) ===")
    print(f"{'Variasi':<22} {'Jawaban':<14} {'Akurasi':<10} {'Absen':<10} {'Putaran':<8} {'Status'}")
    print("-" * 78)

    for nama, img_var in variasi_positif.items():
        img_file = out_dir / f"{nama}.png"
        ok, buf = cv2.imencode(".png", img_var)
        assert ok
        buf.tofile(str(img_file))

        json_file = out_dir / f"{nama}.json"
        dbg_file = (out_dir / f"{nama}_debug.jpg") if args.simpan_debug else None
        rc, hasil = jalankan_pembaca(img_file, layout_path, json_file, dbg_file)
        ev = evaluasi(hasil, kebenaran)
        lolos = rc == 0 and ev["benar_jawaban"] == ev["total_jawaban"] and ev["absen_cocok"]
        if not lolos:
            semua_lolos = False
        absen_str = f"OK ({ev.get('absen_baca')})" if ev["absen_cocok"] else f"BEDA ({ev.get('absen_baca')})"
        putaran_str = f"{ev.get('putaran', '-')}°" if ev["ok"] else "-"
        status_str = "LOLOS" if lolos else f"GAGAL ({ev.get('kode', 'selisih')})"
        print(f"{nama:<22} {ev['benar_jawaban']:>2}/{ev['total_jawaban']:<11} {ev['akurasi_persen']:>6.2f}%   {absen_str:<10} {putaran_str:<8} {status_str}")
        for s in ev["selisih"][:5]:
            print(f"   -> {s}")

    print("\n=== UJI PENOLAKAN (HARUS GAGAL DENGAN PESAN JELAS) ===")
    for nama, (img_var, kode_harap) in variasi_negatif.items():
        img_file = out_dir / f"{nama}.png"
        ok, buf = cv2.imencode(".png", img_var)
        assert ok
        buf.tofile(str(img_file))

        json_file = out_dir / f"{nama}.json"
        rc, hasil = jalankan_pembaca(img_file, layout_path, json_file, None)
        lolos = rc == 2 and hasil.get("ok") is False and hasil.get("kode") in kode_harap
        if not lolos:
            semua_lolos = False
        print(f"{nama:<22} rc={rc} kode={hasil.get('kode')} -> {'LOLOS' if lolos else 'GAGAL'}")
        print(f"   pesan: {hasil.get('pesan')}")

    return 0 if semua_lolos else 1


if __name__ == "__main__":
    sys.exit(main())
