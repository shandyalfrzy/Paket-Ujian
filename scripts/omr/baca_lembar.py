#!/usr/bin/env python3
"""
Pembaca lembar jawab bulatan (OMR) PaketUjian.

Pemakaian:
    python baca_lembar.py <gambar> <layout.json> <hasil.json> [debug.jpg] [--config omr_config.json]

Semua proses lokal (OpenCV + numpy), tanpa jaringan dan tanpa LLM.
Kode keluar: 0 = berhasil dibaca, 2 = lembar tidak bisa dibaca (lihat "kode" dan "pesan"
di hasil.json), 1 = argumen atau galat internal.
"""

from __future__ import annotations

import argparse
import itertools
import json
import math
import os
import sys
from typing import Any

try:
    import cv2
    import numpy as np
except ImportError as exc:  # pragma: no cover - diperiksa lewat pesan ke PHP
    sys.stderr.write(
        "E_PRASYARAT: Pustaka Python belum terpasang (" + str(exc) + "). "
        "Jalankan: pip install -r scripts/omr/requirements.txt\n"
    )
    sys.exit(1)

VERSI = 1
LOKASI_SKRIP = os.path.dirname(os.path.abspath(__file__))
CONFIG_BAWAAN = os.path.join(LOKASI_SKRIP, "omr_config.json")

PESAN = {
    "E_GAMBAR_TIDAK_TERBACA": "Gambar tidak dapat dibuka. Pastikan berkas berformat JPG atau PNG yang valid.",
    "E_LAYOUT_TIDAK_VALID": "Data tata letak lembar jawab tidak valid.",
    "E_KONFIGURASI_TIDAK_VALID": "Berkas konfigurasi OMR tidak valid.",
    "E_RESOLUSI_RENDAH": "Lembar pada foto terlalu kecil. Ambil foto lebih dekat sehingga lembar memenuhi layar.",
    "E_BURAM": "Foto terlalu buram. Ambil ulang foto dengan kamera fokus dan tangan tidak bergoyang.",
    "E_PENANDA_TIDAK_LENGKAP": (
        "Empat kotak hitam di sudut lembar tidak ditemukan. Pastikan seluruh lembar masuk foto "
        "dan keempat kotak sudut terlihat jelas."
    ),
    "E_ORIENTASI_TIDAK_TERDETEKSI": (
        "Arah lembar tidak dapat ditentukan (penanda kecil di dekat sudut kiri atas tidak terlihat)."
    ),
    "E_LURUS_TIDAK_WAJAR": (
        "Hasil pelurusan lembar tidak wajar. Foto lembar dari atas, tegak lurus, dan pastikan kertas tidak terlipat."
    ),
    "E_INTERNAL": "Terjadi kesalahan tak terduga saat membaca lembar.",
}


class GagalBaca(Exception):
    def __init__(self, kode: str, detail: str | None = None):
        self.kode = kode
        self.pesan = PESAN.get(kode, kode)
        self.detail = detail
        super().__init__(f"{kode}: {self.pesan}")


# --------------------------------------------------------------------------- utilitas


def muat_json(path: str, kode_gagal: str) -> dict:
    try:
        with open(path, "r", encoding="utf-8") as f:
            data = json.load(f)
    except (OSError, ValueError) as exc:
        raise GagalBaca(kode_gagal, str(exc)) from exc
    if not isinstance(data, dict):
        raise GagalBaca(kode_gagal, "isi JSON harus berupa objek")
    return data


def validasi_layout(layout: dict) -> None:
    try:
        page = layout["page"]
        float(page["width_mm"]), float(page["height_mm"])
        corners = layout["corner_markers"]
        for nama in ("top_left", "top_right", "bottom_right", "bottom_left"):
            m = corners[nama]
            float(m["x"]), float(m["y"]), float(m["size"])
        om = layout["orientation_marker"]
        float(om["x"]), float(om["y"]), float(om["width"]), float(om["height"])
        for b in layout["answer_bubbles"]:
            int(b["nomor"]), str(b["huruf"]), float(b["x"]), float(b["y"]), float(b["diameter"])
        for b in layout["absen_bubbles"]:
            int(b["digit"]), int(b["nilai"]), float(b["x"]), float(b["y"]), float(b["diameter"])
        int(layout["jumlah_soal"])
    except (KeyError, TypeError, ValueError) as exc:
        raise GagalBaca("E_LAYOUT_TIDAK_VALID", f"field hilang/salah: {exc}") from exc


def pusat_penanda_mm(layout: dict) -> np.ndarray:
    """Pusat empat penanda sudut (mm) dengan urutan TL, TR, BR, BL."""
    pts = []
    for nama in ("top_left", "top_right", "bottom_right", "bottom_left"):
        m = layout["corner_markers"][nama]
        s = float(m["size"])
        pts.append([float(m["x"]) + s / 2.0, float(m["y"]) + s / 2.0])
    return np.array(pts, dtype=np.float32)


def normalisasi_cahaya(gray: np.ndarray, kernel: int) -> np.ndarray:
    """Bagi gambar dengan perkiraan warna kertas setempat -> 1.0 = kertas, 0.0 = hitam."""
    kernel = max(3, kernel | 1)
    latar = cv2.morphologyEx(gray, cv2.MORPH_CLOSE, cv2.getStructuringElement(cv2.MORPH_RECT, (kernel, kernel)))
    latar = cv2.GaussianBlur(latar, (0, 0), kernel / 6.0)
    latar = np.maximum(latar.astype(np.float32), 1.0)
    return np.clip(gray.astype(np.float32) / latar, 0.0, 1.0)


def normalisasi_cahaya_cepat(gray: np.ndarray, kernel: int) -> np.ndarray:
    """Seperti normalisasi_cahaya tetapi latar dihitung pada resolusi seperempat (untuk kanvas besar)."""
    h, w = gray.shape[:2]
    kecil = cv2.resize(gray, (max(1, w // 4), max(1, h // 4)), interpolation=cv2.INTER_AREA)
    k = max(3, (kernel // 4) | 1)
    latar = cv2.morphologyEx(kecil, cv2.MORPH_CLOSE, cv2.getStructuringElement(cv2.MORPH_RECT, (k, k)))
    latar = cv2.GaussianBlur(latar, (0, 0), k / 6.0)
    latar = cv2.resize(latar, (w, h), interpolation=cv2.INTER_LINEAR)
    latar = np.maximum(latar.astype(np.float32), 1.0)
    return np.clip(gray.astype(np.float32) / latar, 0.0, 1.0)


def ketajaman(norm: np.ndarray) -> float:
    """Variansi Laplacian pada gambar ternormalisasi (0..1). Makin kecil makin buram."""
    lap = cv2.Laplacian(norm.astype(np.float32), cv2.CV_32F, ksize=3)
    return float(lap.var())


def urut_searah_jarum(pts: np.ndarray) -> np.ndarray:
    pusat = pts.mean(axis=0)
    sudut = np.arctan2(pts[:, 1] - pusat[1], pts[:, 0] - pusat[0])
    pts = pts[np.argsort(sudut)]  # y ke bawah -> urutan searah jarum jam di layar
    mulai = int(np.argmin(pts[:, 0] + pts[:, 1]))
    return np.roll(pts, -mulai, axis=0)


def luas_poligon(pts: np.ndarray) -> float:
    x, y = pts[:, 0], pts[:, 1]
    return float(abs(np.dot(x, np.roll(y, -1)) - np.dot(y, np.roll(x, -1))) / 2.0)


def sudut_sudut(pts: np.ndarray) -> list[float]:
    hasil = []
    n = len(pts)
    for i in range(n):
        a, b, c = pts[i - 1], pts[i], pts[(i + 1) % n]
        v1, v2 = a - b, c - b
        cos = float(np.dot(v1, v2) / (np.linalg.norm(v1) * np.linalg.norm(v2) + 1e-9))
        hasil.append(math.degrees(math.acos(max(-1.0, min(1.0, cos)))))
    return hasil


def rata_disk(gambar: np.ndarray, cx: float, cy: float, r: float) -> float:
    h, w = gambar.shape[:2]
    ri = int(math.ceil(r)) + 1
    x0, x1 = int(cx) - ri, int(cx) + ri + 1
    y0, y1 = int(cy) - ri, int(cy) + ri + 1
    if x0 < 0 or y0 < 0 or x1 > w or y1 > h:
        x0, y0, x1, y1 = max(0, x0), max(0, y0), min(w, x1), min(h, y1)
        if x1 <= x0 or y1 <= y0:
            return 0.0
    yy, xx = np.mgrid[y0:y1, x0:x1]
    mask = (xx - cx) ** 2 + (yy - cy) ** 2 <= r * r
    if not mask.any():
        return 0.0
    return float(gambar[y0:y1, x0:x1][mask].mean())


# --------------------------------------------------------------------------- penanda sudut


def cari_kandidat_penanda(norm_kerja: np.ndarray, cfg: dict) -> list[dict]:
    d = cfg["deteksi"]
    biner = (norm_kerja < float(d["ambang_biner"])).astype(np.uint8) * 255
    biner = cv2.morphologyEx(biner, cv2.MORPH_OPEN, np.ones((3, 3), np.uint8))
    kontur, _ = cv2.findContours(biner, cv2.RETR_LIST, cv2.CHAIN_APPROX_SIMPLE)

    luas_gambar = float(norm_kerja.shape[0] * norm_kerja.shape[1])
    lmin = float(d["luas_penanda_min_frac"]) * luas_gambar
    lmax = float(d["luas_penanda_max_frac"]) * luas_gambar
    kandidat = []
    for c in kontur:
        luas = cv2.contourArea(c)
        if luas < lmin or luas > lmax:
            continue
        (_, _), (rw, rh), _ = cv2.minAreaRect(c)
        if rw <= 0 or rh <= 0:
            continue
        if min(rw, rh) / max(rw, rh) < float(d["rasio_sisi_min"]):
            continue
        isi_kotak = luas / (rw * rh)
        keliling = cv2.arcLength(c, True)
        approx = cv2.approxPolyDP(c, 0.06 * keliling, True)
        if not ((len(approx) == 4 and isi_kotak >= float(d["isi_kotak_min"])) or isi_kotak >= 0.9):
            continue
        mask = np.zeros(biner.shape, np.uint8)
        cv2.drawContours(mask, [c], -1, 255, thickness=-1)
        padat = cv2.mean(biner, mask=mask)[0] / 255.0
        if padat < float(d["padat_penanda_min"]):
            continue
        m = cv2.moments(c)
        if m["m00"] == 0:
            continue
        kandidat.append({
            "x": m["m10"] / m["m00"],
            "y": m["m01"] / m["m00"],
            "luas": float(luas),
        })
    kandidat.sort(key=lambda k: k["luas"], reverse=True)
    return kandidat[: int(d["maks_kandidat"])]


def pilih_empat_penanda(kandidat: list[dict], layout: dict, cfg: dict) -> np.ndarray | None:
    d = cfg["deteksi"]
    mm = pusat_penanda_mm(layout)
    rasio_ideal = float(np.linalg.norm(mm[3] - mm[0]) / np.linalg.norm(mm[1] - mm[0]))  # tinggi / lebar
    ukuran_mm = float(layout["corner_markers"]["top_left"]["size"])
    rasio_penanda_ideal = ukuran_mm / float(np.linalg.norm(mm[1] - mm[0]))
    tol = float(d["toleransi_rasio_kotak"])

    terbaik, skor_terbaik = None, -1.0
    for kombo in itertools.combinations(kandidat, 4):
        luas = [k["luas"] for k in kombo]
        if max(luas) / max(min(luas), 1e-6) > float(d["rasio_luas_penanda_maks"]):
            continue
        pts = np.array([[k["x"], k["y"]] for k in kombo], dtype=np.float32)
        hull = cv2.convexHull(pts)
        if len(hull) != 4:
            continue
        pts = urut_searah_jarum(pts)
        sisi = [float(np.linalg.norm(pts[(i + 1) % 4] - pts[i])) for i in range(4)]
        a = (sisi[0] + sisi[2]) / 2.0
        b = (sisi[1] + sisi[3]) / 2.0
        panjang, pendek = max(a, b), min(a, b)
        if pendek <= 0:
            continue
        rasio = panjang / pendek
        if not (rasio_ideal * (1 - tol) <= rasio <= rasio_ideal * (1 + tol)):
            continue
        sisi_penanda = math.sqrt(float(np.median(luas)))
        rp = sisi_penanda / pendek
        if not (rasio_penanda_ideal * 0.45 <= rp <= rasio_penanda_ideal * 2.2):
            continue
        skor = luas_poligon(pts)
        if skor > skor_terbaik:
            skor_terbaik, terbaik = skor, pts
    return terbaik


def tentukan_orientasi(pts_img: np.ndarray, norm_img: np.ndarray, layout: dict, cfg: dict) -> tuple[np.ndarray, int, float]:
    """Kembalikan titik penanda berurutan TL,TR,BR,BL (sesuai lembar) beserta putaran (0/90/180/270)."""
    mm = pusat_penanda_mm(layout)
    om = layout["orientation_marker"]
    o_mm = np.array([[[float(om["x"]) + float(om["width"]) / 2.0, float(om["y"]) + float(om["height"]) / 2.0]]],
                    dtype=np.float32)
    r_mm = min(float(om["width"]), float(om["height"])) * 0.3
    rasio_ideal = float(np.linalg.norm(mm[3] - mm[0]) / np.linalg.norm(mm[1] - mm[0]))

    hasil = []
    for k in range(4):
        src = np.roll(pts_img, -k, axis=0).astype(np.float32)
        h_mm2img = cv2.getPerspectiveTransform(mm, src)
        o_img = cv2.perspectiveTransform(o_mm, h_mm2img)[0, 0]
        px_per_mm = float(np.linalg.norm(src[1] - src[0]) / np.linalg.norm(mm[1] - mm[0]))
        gelap = 1.0 - rata_disk(norm_img, float(o_img[0]), float(o_img[1]), max(1.5, r_mm * px_per_mm))
        lebar = (np.linalg.norm(src[1] - src[0]) + np.linalg.norm(src[2] - src[3])) / 2.0
        tinggi = (np.linalg.norm(src[3] - src[0]) + np.linalg.norm(src[2] - src[1])) / 2.0
        potret = (tinggi / max(lebar, 1e-6)) > (1.0 + rasio_ideal) / 2.0 * 0.85
        hasil.append((k, gelap, potret, src))

    ambang = float(cfg["orientasi"]["ambang_gelap"])
    calon = [h for h in hasil if h[2] and h[1] >= ambang] or [h for h in hasil if h[1] >= ambang]
    if not calon:
        raise GagalBaca("E_ORIENTASI_TIDAK_TERDETEKSI")
    k, gelap, _, src = max(calon, key=lambda h: h[1])

    # Arah "atas" lembar di gambar -> putaran lembar (dibulatkan ke 90 derajat).
    atas = src[0] - src[3]
    derajat = math.degrees(math.atan2(atas[0], -atas[1]))
    putaran = int(round(derajat / 90.0)) * 90 % 360
    return src, putaran, gelap


# --------------------------------------------------------------------------- bulatan


def templat_cincin(r: float, s: float) -> tuple[np.ndarray, int]:
    """Templat korelasi: cincin tepi bulatan positif, sekeliling luar negatif, bagian dalam diabaikan."""
    luar = r + 1.6 * s
    half = int(math.ceil(luar)) + 1
    yy, xx = np.mgrid[-half:half + 1, -half:half + 1]
    dist = np.sqrt(xx ** 2 + yy ** 2)
    pos = np.abs(dist - r) <= 0.45 * s
    neg = (dist >= r + 0.9 * s) & (dist <= luar)
    t = np.zeros(dist.shape, np.float32)
    t[pos] = 1.0 / max(pos.sum(), 1)
    t[neg] = -1.0 / max(neg.sum(), 1)
    return t, half


def geser_kelompok(
    gelap: np.ndarray,
    pusat_px: list[tuple[float, float]],
    r: float,
    s: float,
    cari: int,
    skor_min: float = 0.15,
) -> tuple[int, int]:
    """Cari pergeseran (dx, dy) terbaik untuk satu baris bulatan (gabungan korelasi semua bulatan)."""
    if cari <= 0 or not pusat_px:
        return 0, 0
    t, half = templat_cincin(r, s)
    total = None
    terpakai = 0
    h, w = gelap.shape
    for cx, cy in pusat_px:
        x0, y0 = int(round(cx)) - half - cari, int(round(cy)) - half - cari
        x1, y1 = int(round(cx)) + half + cari + 1, int(round(cy)) + half + cari + 1
        if x0 < 0 or y0 < 0 or x1 > w or y1 > h:
            continue
        res = cv2.matchTemplate(gelap[y0:y1, x0:x1], t, cv2.TM_CCORR)
        total = res if total is None else total + res
        terpakai += 1
    if total is None or terpakai == 0:
        return 0, 0
    _, maks_val, _, maks = cv2.minMaxLoc(total)
    if (maks_val / terpakai) < skor_min:
        return 0, 0
    return maks[0] - cari, maks[1] - cari


def ukur_kelompok(gelap: np.ndarray, items: list[dict], s: float, cfg: dict) -> dict[Any, float]:
    """items: [{kunci, x_mm, y_mm, d_mm}] satu baris. Kembalikan kunci -> kegelapan area dalam."""
    if not items:
        return {}
    r = float(items[0]["d_mm"]) / 2.0 * s
    cari = int(round(float(cfg["bulatan"]["cari_geser_mm"]) * s))
    skor_min = float(cfg["bulatan"].get("skor_cincin_min", 0.15))
    pusat = [(it["x_mm"] * s, it["y_mm"] * s) for it in items]
    dx, dy = geser_kelompok(gelap, pusat, r, s, cari, skor_min)
    r_dalam = r * float(cfg["bulatan"]["rasio_area_dalam"])
    hasil = {}
    for it, (cx, cy) in zip(items, pusat):
        hasil[it["kunci"]] = rata_disk(gelap, cx + dx, cy + dy, r_dalam)
    return hasil, (dx, dy)


def nilai_status(nilai_rel: dict[str, float], cfg: dict) -> tuple[str | None, str, list[str]]:
    a = cfg["ambang"]
    t_isi, t_ragu, selisih = float(a["terisi"]), float(a["ragu"]), float(a["selisih_dominan"])
    terisi = sorted([h for h, v in nilai_rel.items() if v >= t_isi], key=lambda h: -nilai_rel[h])
    tengah = sorted([h for h, v in nilai_rel.items() if t_ragu <= v < t_isi], key=lambda h: -nilai_rel[h])

    if len(terisi) >= 2:
        return None, "ganda", terisi
    if len(terisi) == 1:
        if not tengah or nilai_rel[terisi[0]] - nilai_rel[tengah[0]] >= selisih:
            return terisi[0], "ok", terisi
        return terisi[0], "ragu", terisi + tengah
    if tengah:
        return tengah[0], "ragu", tengah
    return None, "kosong", []


# --------------------------------------------------------------------------- utama


def baca(gambar_bgr_atau_gray: np.ndarray, layout: dict, cfg: dict) -> tuple[dict, np.ndarray]:
    """Baca satu lembar. Kembalikan (hasil, kanvas_lurus_gray). Melempar GagalBaca bila gagal."""
    validasi_layout(layout)
    if gambar_bgr_atau_gray is None or gambar_bgr_atau_gray.size == 0:
        raise GagalBaca("E_GAMBAR_TIDAK_TERBACA")

    gray = gambar_bgr_atau_gray
    if gray.ndim == 3:
        gray = cv2.cvtColor(gray, cv2.COLOR_BGR2GRAY)

    d = cfg["deteksi"]
    h0, w0 = gray.shape[:2]
    skala_kerja = float(d["sisi_panjang_kerja_px"]) / max(h0, w0)
    if skala_kerja > 1.0:
        skala_kerja = 1.0
    kerja = cv2.resize(gray, (max(1, int(w0 * skala_kerja)), max(1, int(h0 * skala_kerja))),
                       interpolation=cv2.INTER_AREA) if skala_kerja < 1.0 else gray.copy()
    kernel = int(float(d["kernel_latar_frac"]) * max(kerja.shape[:2]))
    norm_kerja = normalisasi_cahaya(kerja, kernel)

    kandidat = cari_kandidat_penanda(norm_kerja, cfg)
    pts_kerja = pilih_empat_penanda(kandidat, layout, cfg)
    if pts_kerja is None:
        if ketajaman(norm_kerja) < float(cfg["ketajaman_min"]):
            raise GagalBaca("E_BURAM")
        raise GagalBaca("E_PENANDA_TIDAK_LENGKAP", f"{len(kandidat)} kandidat kotak ditemukan")

    # Kewajaran bentuk segi empat penanda.
    kw = cfg["kewajaran"]
    sudut = sudut_sudut(pts_kerja)
    if min(sudut) < float(kw["sudut_min_derajat"]) or max(sudut) > float(kw["sudut_max_derajat"]):
        raise GagalBaca("E_LURUS_TIDAK_WAJAR", f"sudut {['%.0f' % s for s in sudut]}")
    if luas_poligon(pts_kerja) < float(kw["luas_lembar_min_frac"]) * norm_kerja.size:
        raise GagalBaca("E_RESOLUSI_RENDAH", "lembar menempati area foto terlalu kecil")

    pts_urut, putaran, _ = tentukan_orientasi(pts_kerja, norm_kerja, layout, cfg)
    pts_asli = pts_urut / skala_kerja

    mm = pusat_penanda_mm(layout)
    px_per_mm_foto = float(np.linalg.norm(pts_asli[1] - pts_asli[0]) / np.linalg.norm(mm[1] - mm[0]))
    if px_per_mm_foto < float(d["px_per_mm_min"]):
        raise GagalBaca("E_RESOLUSI_RENDAH", f"{px_per_mm_foto:.2f} px/mm")

    s = float(cfg["skala_px_per_mm"])
    lebar = int(round(float(layout["page"]["width_mm"]) * s))
    tinggi = int(round(float(layout["page"]["height_mm"]) * s))
    hmat = cv2.getPerspectiveTransform(pts_asli.astype(np.float32), (mm * s).astype(np.float32))
    lurus = cv2.warpPerspective(gray, hmat, (lebar, tinggi), flags=cv2.INTER_LINEAR,
                                borderMode=cv2.BORDER_CONSTANT, borderValue=255)

    d_bulatan = float(layout["answer_bubbles"][0]["diameter"]) if layout["answer_bubbles"] else 6.0
    norm = normalisasi_cahaya_cepat(lurus, int(d_bulatan * 2.5 * s))
    gelap = 1.0 - norm

    # Pastikan keempat penanda benar-benar gelap di hasil pelurusan.
    for nama, m in layout["corner_markers"].items():
        c = (float(m["x"]) + float(m["size"]) / 2.0) * s, (float(m["y"]) + float(m["size"]) / 2.0) * s
        if rata_disk(gelap, c[0], c[1], float(m["size"]) * 0.3 * s) < float(kw["gelap_penanda_min"]):
            raise GagalBaca("E_LURUS_TIDAK_WAJAR", f"penanda {nama} tidak gelap setelah pelurusan")

    tajam = ketajaman(cv2.resize(norm, (lebar // 2, tinggi // 2), interpolation=cv2.INTER_AREA))
    if tajam < float(cfg["ketajaman_min"]):
        raise GagalBaca("E_BURAM", f"ketajaman {tajam:.5f}")

    # ---- ukur semua bulatan per baris
    baris_jawaban: dict[int, list[dict]] = {}
    for b in layout["answer_bubbles"]:
        baris_jawaban.setdefault(int(b["nomor"]), []).append(
            {"kunci": str(b["huruf"]), "x_mm": float(b["x"]), "y_mm": float(b["y"]), "d_mm": float(b["diameter"])}
        )
    baris_absen: dict[int, list[dict]] = {}
    for b in layout["absen_bubbles"]:
        baris_absen.setdefault(int(b["digit"]), []).append(
            {"kunci": str(int(b["nilai"])), "x_mm": float(b["x"]), "y_mm": float(b["y"]), "d_mm": float(b["diameter"])}
        )

    mentah_jawaban, geser_jawaban = {}, {}
    for nomor, items in baris_jawaban.items():
        mentah_jawaban[nomor], geser_jawaban[nomor] = ukur_kelompok(gelap, items, s, cfg)
    mentah_absen, geser_absen = {}, {}
    for digit, items in baris_absen.items():
        mentah_absen[digit], geser_absen[digit] = ukur_kelompok(gelap, items, s, cfg)

    semua = [v for baris in mentah_jawaban.values() for v in baris.values()] + \
            [v for baris in mentah_absen.values() for v in baris.values()]
    dasar = float(np.median(semua)) if semua else 0.0

    jawaban, ringkasan = {}, {"ok": 0, "kosong": 0, "ganda": 0, "ragu": 0}
    for nomor in sorted(mentah_jawaban):
        rel = {h: round(v - dasar, 4) for h, v in mentah_jawaban[nomor].items()}
        huruf, status, tanda = nilai_status(rel, cfg)
        jawaban[str(nomor)] = {"huruf": huruf, "status": status, "nilai": rel, "_tanda": tanda}
        ringkasan[status] += 1

    absen = {"angka": None}
    digit_nama = {1: "puluhan", 2: "satuan"}
    angka_ok = True
    nilai_digit = []
    for digit in sorted(mentah_absen):
        rel = {h: round(v - dasar, 4) for h, v in mentah_absen[digit].items()}
        huruf, status, tanda = nilai_status(rel, cfg)
        absen[digit_nama.get(digit, str(digit))] = {"angka": int(huruf) if huruf is not None else None,
                                                    "status": status, "nilai": rel, "_tanda": tanda}
        if status != "ok":
            angka_ok = False
        else:
            nilai_digit.append(int(huruf))
    if angka_ok and len(nilai_digit) == 2:
        absen["angka"] = nilai_digit[0] * 10 + nilai_digit[1]

    hasil = {
        "ok": True,
        "versi": VERSI,
        "putaran_derajat": putaran,
        "skala_px_per_mm": s,
        "ketajaman": round(tajam, 5),
        "dasar_kegelapan": round(dasar, 4),
        "jumlah_soal": int(layout["jumlah_soal"]),
        "jawaban": jawaban,
        "no_absen": absen,
        "ringkasan": ringkasan,
        "_geser": {"jawaban": geser_jawaban, "absen": geser_absen},
    }
    return hasil, lurus


def gambar_debug(lurus: np.ndarray, hasil: dict, layout: dict, cfg: dict) -> np.ndarray:
    s = float(hasil["skala_px_per_mm"])
    kanvas = cv2.cvtColor(lurus, cv2.COLOR_GRAY2BGR)
    hijau, merah = (0, 160, 0), (0, 0, 220)
    tebal = max(2, int(0.5 * s))

    def lingkar(x_mm, y_mm, d_mm, geser, warna, t):
        c = (int(round(x_mm * s + geser[0])), int(round(y_mm * s + geser[1])))
        cv2.circle(kanvas, c, int(round((d_mm / 2.0 + 0.8) * s)), warna, t, cv2.LINE_AA)

    for b in layout["answer_bubbles"]:
        nomor = int(b["nomor"])
        info = hasil["jawaban"].get(str(nomor))
        if info is None:
            continue
        geser = hasil["_geser"]["jawaban"].get(nomor, (0, 0))
        if info["status"] == "ok":
            if b["huruf"] == info["huruf"]:
                lingkar(float(b["x"]), float(b["y"]), float(b["diameter"]), geser, hijau, tebal)
        else:
            t = tebal if b["huruf"] in info["_tanda"] else max(1, tebal // 2)
            lingkar(float(b["x"]), float(b["y"]), float(b["diameter"]), geser, merah, t)

    nama = {1: "puluhan", 2: "satuan"}
    for b in layout["absen_bubbles"]:
        digit = int(b["digit"])
        info = hasil["no_absen"].get(nama.get(digit, str(digit)))
        if info is None:
            continue
        geser = hasil["_geser"]["absen"].get(digit, (0, 0))
        kunci = str(int(b["nilai"]))
        if info["status"] == "ok":
            if info["angka"] is not None and kunci == str(info["angka"]):
                lingkar(float(b["x"]), float(b["y"]), float(b["diameter"]), geser, hijau, tebal)
        else:
            t = tebal if kunci in info["_tanda"] else max(1, tebal // 2)
            lingkar(float(b["x"]), float(b["y"]), float(b["diameter"]), geser, merah, t)

    skala = float(cfg["debug"]["skala"])
    if skala != 1.0:
        kanvas = cv2.resize(kanvas, (int(kanvas.shape[1] * skala), int(kanvas.shape[0] * skala)),
                            interpolation=cv2.INTER_AREA)
    return kanvas


def bersihkan(hasil: dict) -> dict:
    """Buang field internal (diawali '_') sebelum ditulis ke JSON."""
    out = {k: v for k, v in hasil.items() if not k.startswith("_")}
    out["jawaban"] = {n: {k: v for k, v in info.items() if not k.startswith("_")} for n, info in hasil["jawaban"].items()}
    out["no_absen"] = {k: ({kk: vv for kk, vv in v.items() if not kk.startswith("_")} if isinstance(v, dict) else v)
                       for k, v in hasil["no_absen"].items()}
    return out


def muat_config(path: str | None) -> dict:
    cfg = muat_json(path or CONFIG_BAWAAN, "E_KONFIGURASI_TIDAK_VALID")
    for kunci in ("skala_px_per_mm", "deteksi", "orientasi", "kewajaran", "ketajaman_min", "bulatan", "ambang", "debug"):
        if kunci not in cfg:
            raise GagalBaca("E_KONFIGURASI_TIDAK_VALID", f"kunci '{kunci}' tidak ada")
    return cfg


def tulis_json(path: str, data: dict) -> None:
    folder = os.path.dirname(os.path.abspath(path))
    os.makedirs(folder, exist_ok=True)
    tmp = path + ".tmp"
    with open(tmp, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False, indent=2)
    os.replace(tmp, path)


def main(argv: list[str] | None = None) -> int:
    ap = argparse.ArgumentParser(description="Baca lembar jawab OMR PaketUjian (lokal, tanpa jaringan).")
    ap.add_argument("gambar")
    ap.add_argument("layout")
    ap.add_argument("keluaran")
    ap.add_argument("debug", nargs="?", default=None)
    ap.add_argument("--config", default=None)
    args = ap.parse_args(argv)

    try:
        cfg = muat_config(args.config)
        layout = muat_json(args.layout, "E_LAYOUT_TIDAK_VALID")
        data = np.fromfile(args.gambar, dtype=np.uint8) if os.path.isfile(args.gambar) else None
        img = cv2.imdecode(data, cv2.IMREAD_GRAYSCALE) if data is not None and data.size else None
        if img is None:
            raise GagalBaca("E_GAMBAR_TIDAK_TERBACA")
        hasil, lurus = baca(img, layout, cfg)
        if args.debug:
            dbg = gambar_debug(lurus, hasil, layout, cfg)
            ok, buf = cv2.imencode(".jpg", dbg, [cv2.IMWRITE_JPEG_QUALITY, int(cfg["debug"]["kualitas_jpg"])])
            if ok:
                os.makedirs(os.path.dirname(os.path.abspath(args.debug)), exist_ok=True)
                buf.tofile(args.debug)
        tulis_json(args.keluaran, bersihkan(hasil))
        return 0
    except GagalBaca as g:
        tulis_json(args.keluaran, {"ok": False, "versi": VERSI, "kode": g.kode, "pesan": g.pesan, "detail": g.detail})
        sys.stderr.write(f"{g.kode}: {g.pesan}\n")
        return 2
    except Exception as exc:  # pragma: no cover
        try:
            tulis_json(args.keluaran, {"ok": False, "versi": VERSI, "kode": "E_INTERNAL",
                                       "pesan": PESAN["E_INTERNAL"], "detail": repr(exc)})
        except Exception:
            pass
        sys.stderr.write(f"E_INTERNAL: {exc!r}\n")
        return 1


if __name__ == "__main__":
    sys.exit(main())
