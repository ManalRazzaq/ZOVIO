"""
ZOVIO Restaurant Ordering, Dine-In & AI Assistant System
Final Academic Presentation Generator (16:9 Widescreen PPTX)
"""

import os
from PIL import Image as PILImage
from pptx import Presentation
from pptx.chart.data import CategoryChartData
from pptx.dml.color import RGBColor
from pptx.enum.chart import XL_CHART_TYPE, XL_LEGEND_POSITION
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import MSO_ANCHOR, PP_ALIGN
from pptx.util import Inches, Pt

# ─── Paths ────────────────────────────────────────────────────────────────────
SCREENS_DIR = r"C:\Users\minal\.gemini\antigravity\brain\31b93f2c-a28a-44f9-a530-9417c4f55278\scratch\screens"
LOGO_PATH = r"c:\xampp\htdocs\restaurant_system\uploads\dishes\LOGO.png"
OUTPUT_PPTX = r"c:\xampp\htdocs\restaurant_system\ZOVIO_Final_Presentation.pptx"

# ─── Brand Palette ────────────────────────────────────────────────────────────
C_CHARCOAL = RGBColor(0x1A, 0x1E, 0x24)
C_DARK_ALT = RGBColor(0x23, 0x29, 0x33)
C_CRIMSON = RGBColor(0x94, 0x1A, 0x1A)
C_CRIMSON_LT = RGBColor(0xB9, 0x2B, 0x27)
C_GOLD = RGBColor(0xE5, 0xA9, 0x3B)
C_CREAM = RGBColor(0xFA, 0xF9, 0xF6)
C_CARD_BG = RGBColor(0xFF, 0xFF, 0xFF)
C_SOFT_GRAY = RGBColor(0xF3, 0xF1, 0xEC)
C_BORDER = RGBColor(0xDD, 0xD8, 0xD0)
C_TEXT = RGBColor(0x1F, 0x29, 0x37)
C_MUTED = RGBColor(0x5B, 0x64, 0x72)
C_WHITE = RGBColor(0xFF, 0xFF, 0xFF)
C_TEAL = RGBColor(0x0F, 0x76, 0x6E)
C_BLUE = RGBColor(0x1D, 0x4E, 0xD8)
C_GREEN = RGBColor(0x15, 0x80, 0x3D)
C_PURPLE = RGBColor(0x6D, 0x28, 0xD9)

FONT_HEAD = "Georgia"
FONT_BODY = "Calibri"

SLIDE_W = Inches(13.333)
SLIDE_H = Inches(7.5)


# ─── Helper Functions ─────────────────────────────────────────────────────────
def set_bg(slide, color):
    bg = slide.background
    fill = bg.fill
    fill.solid()
    fill.fore_color.rgb = color


def add_rect(slide, left, top, width, height, fill_color, border_color=None, border_pt=0.75, rounded=False):
    shape_type = MSO_SHAPE.ROUNDED_RECTANGLE if rounded else MSO_SHAPE.RECTANGLE
    shp = slide.shapes.add_shape(shape_type, left, top, width, height)
    if rounded and len(shp.adjustments) > 0:
        shp.adjustments[0] = 0.06
    shp.fill.solid()
    shp.fill.fore_color.rgb = fill_color
    if border_color is not None:
        shp.line.color.rgb = border_color
        shp.line.width = Pt(border_pt)
    else:
        shp.line.fill.background()
    return shp


def add_text_box(slide, left, top, width, height, text, font_name=FONT_BODY, font_size=14,
                 bold=False, italic=False, color=C_TEXT, align=PP_ALIGN.LEFT, valign=MSO_ANCHOR.TOP):
    tb = slide.shapes.add_textbox(left, top, width, height)
    tf = tb.text_frame
    tf.word_wrap = True
    tf.vertical_anchor = valign
    tf.margin_left = Inches(0.04)
    tf.margin_right = Inches(0.04)
    tf.margin_top = Inches(0.02)
    tf.margin_bottom = Inches(0.02)
    p = tf.paragraphs[0]
    p.alignment = align
    r = p.add_run()
    r.text = text
    r.font.name = font_name
    r.font.size = Pt(font_size)
    r.font.bold = bold
    r.font.italic = italic
    r.font.color.rgb = color
    return tb


def add_bullets_box(slide, left, top, width, height, items, font_size=13.5, space_after=8, color=C_TEXT):
    tb = slide.shapes.add_textbox(left, top, width, height)
    tf = tb.text_frame
    tf.word_wrap = True
    tf.margin_left = Inches(0.05)
    tf.margin_right = Inches(0.05)
    tf.margin_top = Inches(0.03)
    for idx, item in enumerate(items):
        p = tf.paragraphs[0] if idx == 0 else tf.add_paragraph()
        p.space_after = Pt(space_after)
        p.line_spacing = 1.18
        if isinstance(item, tuple):
            lead, rest = item
            r0 = p.add_run()
            r0.text = "▸ "
            r0.font.name = FONT_BODY
            r0.font.size = Pt(font_size)
            r0.font.bold = True
            r0.font.color.rgb = C_CRIMSON

            r1 = p.add_run()
            r1.text = lead + " "
            r1.font.name = FONT_BODY
            r1.font.size = Pt(font_size)
            r1.font.bold = True
            r1.font.color.rgb = C_CHARCOAL

            r2 = p.add_run()
            r2.text = rest
            r2.font.name = FONT_BODY
            r2.font.size = Pt(font_size)
            r2.font.color.rgb = color
        else:
            r = p.add_run()
            r.text = "▸ " + item
            r.font.name = FONT_BODY
            r.font.size = Pt(font_size)
            r.font.color.rgb = color
    return tb


def add_chrome(slide, title, subtitle, slide_num, total_slides=14):
    set_bg(slide, C_CREAM)
    # Top charcoal header bar
    add_rect(slide, Inches(0), Inches(0), SLIDE_W, Inches(0.95), C_CHARCOAL)
    # Crimson left accent bar & bottom strip
    add_rect(slide, Inches(0), Inches(0), Inches(0.14), Inches(0.95), C_CRIMSON)
    add_rect(slide, Inches(0), Inches(0.95), SLIDE_W, Inches(0.045), C_CRIMSON)

    add_text_box(slide, Inches(0.35), Inches(0.11), Inches(9.8), Inches(0.45),
                 title, font_name=FONT_HEAD, font_size=22, bold=True, color=C_WHITE)
    add_text_box(slide, Inches(0.35), Inches(0.55), Inches(9.8), Inches(0.32),
                 subtitle, font_name=FONT_BODY, font_size=11.5, italic=True, color=C_GOLD)

    # Top-right badge
    add_text_box(slide, Inches(10.4), Inches(0.28), Inches(2.6), Inches(0.4),
                 "ZOVIO  •  AI PROJECT", font_name=FONT_BODY, font_size=10.5, bold=True,
                 color=RGBColor(0xD1, 0xD5, 0xDB), align=PP_ALIGN.RIGHT)

    # Footer
    add_rect(slide, Inches(0), Inches(7.14), SLIDE_W, Inches(0.36), C_SOFT_GRAY)
    add_rect(slide, Inches(0), Inches(7.13), SLIDE_W, Inches(0.015), C_BORDER)
    add_text_box(slide, Inches(0.35), Inches(7.18), Inches(9.0), Inches(0.26),
                 "ZOVIO: Restaurant Ordering, Dine-In & AI Assistant System  |  Artificial Intelligence (Sir Maaz)",
                 font_name=FONT_BODY, font_size=9.5, color=C_MUTED)
    add_text_box(slide, Inches(11.4), Inches(7.18), Inches(1.6), Inches(0.26),
                 f"Slide {slide_num} / {total_slides}", font_name=FONT_BODY, font_size=9.5, bold=True,
                 color=C_CRIMSON, align=PP_ALIGN.RIGHT)


def add_framed_image(slide, filename, left, top, max_w, max_h, caption=None):
    path = os.path.join(SCREENS_DIR, filename)
    with PILImage.open(path) as im:
        iw, ih = im.size
    scale = min(max_w / iw, max_h / ih)
    dw, dh = iw * scale, ih * scale
    cx = left + (max_w - dw) / 2
    cy = top + (max_h - dh) / 2

    # Card frame behind image
    pad = Inches(0.05)
    add_rect(slide, cx - pad, cy - pad, dw + 2 * pad, dh + 2 * pad, C_WHITE, border_color=C_BORDER, border_pt=1.0, rounded=False)
    slide.shapes.add_picture(path, cx, cy, width=dw, height=dh)
    if caption:
        add_text_box(slide, left, cy + dh + Inches(0.08), max_w, Inches(0.32),
                     caption, font_name=FONT_BODY, font_size=10.5, bold=True, italic=True,
                     color=C_MUTED, align=PP_ALIGN.CENTER)


def add_card(slide, left, top, width, height, title, accent_color=C_CRIMSON):
    add_rect(slide, left, top, width, height, C_WHITE, border_color=C_BORDER, border_pt=1.0, rounded=True)
    add_rect(slide, left, top, width, Inches(0.38), accent_color)
    add_text_box(slide, left + Inches(0.12), top + Inches(0.06), width - Inches(0.24), Inches(0.28),
                 title, font_name=FONT_BODY, font_size=12.5, bold=True, color=C_WHITE)


def style_table(table, col_widths, header_color=C_CHARCOAL, font_size=10.5):
    for i, w in enumerate(col_widths):
        table.columns[i].width = int(w)
    for r_idx, row in enumerate(table.rows):
        for c_idx, cell in enumerate(row.cells):
            cell.vertical_anchor = MSO_ANCHOR.MIDDLE
            cell.margin_left = Inches(0.08)
            cell.margin_right = Inches(0.08)
            cell.margin_top = Inches(0.04)
            cell.margin_bottom = Inches(0.04)
            cell.fill.solid()
            if r_idx == 0:
                cell.fill.fore_color.rgb = header_color
            else:
                cell.fill.fore_color.rgb = C_SOFT_GRAY if r_idx % 2 == 1 else C_WHITE
            for p in cell.text_frame.paragraphs:
                p.alignment = PP_ALIGN.LEFT
                for run in p.runs:
                    run.font.name = FONT_BODY
                    run.font.size = Pt(font_size)
                    if r_idx == 0:
                        run.font.bold = True
                        run.font.color.rgb = C_WHITE
                    else:
                        run.font.color.rgb = C_TEXT
                        if c_idx == 0:
                            run.font.bold = True


# ─── Build All 14 Slides ──────────────────────────────────────────────────────
def main():
    prs = Presentation()
    prs.slide_width = SLIDE_W
    prs.slide_height = SLIDE_H
    blank_layout = prs.slide_layouts[6]

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 1: TITLE SLIDE
    # ══════════════════════════════════════════════════════════════════════════
    s1 = prs.slides.add_slide(blank_layout)
    set_bg(s1, C_CHARCOAL)
    add_rect(s1, Inches(0), Inches(0), Inches(0.38), SLIDE_H, C_CRIMSON)
    add_rect(s1, Inches(0.38), Inches(0), Inches(0.08), SLIDE_H, C_GOLD)
    add_rect(s1, Inches(0.46), Inches(6.95), SLIDE_W - Inches(0.46), Inches(0.55), C_CRIMSON)

    if os.path.exists(LOGO_PATH):
        add_rect(s1, Inches(0.95), Inches(0.65), Inches(1.15), Inches(1.15), C_WHITE, rounded=True)
        s1.shapes.add_picture(LOGO_PATH, Inches(1.03), Inches(0.73), width=Inches(0.99), height=Inches(0.99))

    add_text_box(s1, Inches(2.3), Inches(0.75), Inches(10.3), Inches(0.35),
                 "FINAL PROJECT PRESENTATION  •  ARTIFICIAL INTELLIGENCE",
                 font_name=FONT_BODY, font_size=13, bold=True, color=C_GOLD)
    add_text_box(s1, Inches(2.3), Inches(1.12), Inches(10.3), Inches(0.7),
                 "ZOVIO", font_name=FONT_HEAD, font_size=40, bold=True, color=C_WHITE)
    add_text_box(s1, Inches(0.95), Inches(1.92), Inches(11.6), Inches(0.55),
                 "Restaurant Ordering, Dine-In & AI Assistant System",
                 font_name=FONT_HEAD, font_size=24, bold=True, color=C_GOLD)
    add_text_box(s1, Inches(0.95), Inches(2.5), Inches(11.5), Inches(0.4),
                 "Full-Stack Web Platform with Deterministic NLP Meal Curation & A* Delivery Route Search",
                 font_name=FONT_BODY, font_size=14.5, italic=True, color=RGBColor(0xD1, 0xD5, 0xDB))

    # Course / Instructor Box
    add_rect(s1, Inches(0.95), Inches(3.25), Inches(4.9), Inches(3.2), C_DARK_ALT, border_color=C_CRIMSON, border_pt=1.5, rounded=True)
    add_text_box(s1, Inches(1.2), Inches(3.45), Inches(4.4), Inches(0.35),
                 "COURSE DETAILS", font_name=FONT_BODY, font_size=12, bold=True, color=C_GOLD)
    add_text_box(s1, Inches(1.2), Inches(3.92), Inches(4.4), Inches(0.65),
                 "Course: Artificial Intelligence\nInstructor: Sir Maaz",
                 font_name=FONT_BODY, font_size=16, bold=True, color=C_WHITE)
    add_text_box(s1, Inches(1.2), Inches(4.78), Inches(4.4), Inches(0.6),
                 "Submission Date:\nDecember 13, 2026",
                 font_name=FONT_BODY, font_size=14, color=RGBColor(0xE5, 0xE7, 0xEB))
    add_text_box(s1, Inches(1.2), Inches(5.65), Inches(4.4), Inches(0.6),
                 "Stack: PHP 8.2  |  MySQL (13 Tables)\nBootstrap 5.3.3  |  ZOVIO AI & A*",
                 font_name=FONT_BODY, font_size=12.5, color=RGBColor(0x9C, 0xA3, 0xAF))

    # Group Members Box
    add_rect(s1, Inches(6.15), Inches(3.25), Inches(6.45), Inches(3.2), C_DARK_ALT, border_color=C_GOLD, border_pt=1.2, rounded=True)
    add_text_box(s1, Inches(6.4), Inches(3.45), Inches(5.9), Inches(0.35),
                 "SUBMITTED BY (GROUP MEMBERS)", font_name=FONT_BODY, font_size=12, bold=True, color=C_GOLD)

    tbl_s1 = s1.shapes.add_table(4, 3, Inches(6.4), Inches(3.95), Inches(5.95), Inches(2.15)).table
    s1_rows = [
        ["Sr.", "Student Name", "Student ID"],
        ["01", "Manal Razzaq", "BIT-25F-042"],
        ["02", "Amna Rashid", "BIT-25F-022"],
        ["03", "Mehak Chandio", "BIT-25F-050"],
    ]
    for ri, row in enumerate(s1_rows):
        for ci, val in enumerate(row):
            c = tbl_s1.cell(ri, ci)
            c.text = val
            c.vertical_anchor = MSO_ANCHOR.MIDDLE
            c.fill.solid()
            c.fill.fore_color.rgb = C_CRIMSON if ri == 0 else (C_CHARCOAL if ri % 2 == 1 else C_DARK_ALT)
            for p in c.text_frame.paragraphs:
                for run in p.runs:
                    run.font.name = FONT_BODY
                    run.font.size = Pt(13)
                    run.font.bold = (ri == 0 or ci == 1)
                    run.font.color.rgb = C_WHITE if ri == 0 or ci != 2 else C_GOLD
    tbl_s1.columns[0].width = Inches(0.65)
    tbl_s1.columns[1].width = Inches(3.15)
    tbl_s1.columns[2].width = Inches(2.15)

    add_text_box(s1, Inches(0.95), Inches(7.05), Inches(11.6), Inches(0.35),
                 "Department of Computer Science & Software Engineering  •  Academic Final Project Defense",
                 font_name=FONT_BODY, font_size=11.5, bold=True, color=C_WHITE, align=PP_ALIGN.CENTER)

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 2: PRESENTATION AGENDA
    # ══════════════════════════════════════════════════════════════════════════
    s2 = prs.slides.add_slide(blank_layout)
    add_chrome(s2, "Presentation Agenda", "Structured walkthrough from problem formulation to AI verification", 2)

    agenda_items = [
        ("01", "Introduction & Background", "Digital hospitality scope across 42 PHP files & Karachi delivery zones", C_CRIMSON),
        ("02", "Problem & Objectives", "Addressing manual errors, overbooking, AI cost, and web security gaps", C_BLUE),
        ("03", "Tech Stack & Architecture", "Four-tier monolithic PHP 8.2 / PDO / Bootstrap 5.3.3 / MySQL design", C_TEAL),
        ("04", "Database & Flowcharts", "13-table InnoDB schema (ERD), Order Checkout & Table Allocation logic", C_PURPLE),
        ("05", "ZOVIO AI & A* Route Search", "Deterministic NLP meal curation, budget combos, and BFS/DFS/UCS/A*", C_CRIMSON_LT),
        ("06", "Live UI & Admin Suite", "Storefront, Beverage Studio, Reservations, Customer & Admin Portals", C_GOLD),
        ("07", "Security & Test Results", "SEC-01 to SEC-07 hardening, 42-file lint pass & A* performance benchmark", C_GREEN),
        ("08", "Conclusion & Roadmap", "Key engineering outcomes and future production enhancements", C_CHARCOAL),
    ]
    for idx, (num, head, desc, col) in enumerate(agenda_items):
        col_i = idx % 2
        row_i = idx // 2
        x = Inches(0.55) + col_i * Inches(6.25)
        y = Inches(1.3) + row_i * Inches(1.42)
        add_rect(s2, x, y, Inches(5.95), Inches(1.2), C_WHITE, border_color=C_BORDER, border_pt=1.0, rounded=True)
        add_rect(s2, x + Inches(0.15), y + Inches(0.22), Inches(0.75), Inches(0.75), col, rounded=True)
        add_text_box(s2, x + Inches(0.15), y + Inches(0.36), Inches(0.75), Inches(0.45),
                     num, font_name=FONT_HEAD, font_size=18, bold=True, color=C_WHITE, align=PP_ALIGN.CENTER)
        add_text_box(s2, x + Inches(1.05), y + Inches(0.18), Inches(4.75), Inches(0.35),
                     head, font_name=FONT_HEAD, font_size=15, bold=True, color=C_CHARCOAL)
        add_text_box(s2, x + Inches(1.05), y + Inches(0.54), Inches(4.75), Inches(0.55),
                     desc, font_name=FONT_BODY, font_size=12, color=C_MUTED)

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 3: INTRODUCTION & SYSTEM SCOPE
    # ══════════════════════════════════════════════════════════════════════════
    s3 = prs.slides.add_slide(blank_layout)
    add_chrome(s3, "1. Introduction & System Scope", "Unified restaurant ordering, dine-in reservations, and AI assistance", 3)

    add_card(s3, Inches(0.45), Inches(1.25), Inches(6.15), Inches(5.65), "Platform Overview & Capabilities", C_CRIMSON)
    add_bullets_box(s3, Inches(0.65), Inches(1.78), Inches(5.75), Inches(4.95), [
        ("Target Domain:", "Modern full-stack restaurant platform serving 10 Karachi delivery zones (SMCHS, PECHS, DHA, Clifton, Gulshan, Saddar)."),
        ("Customer Storefront:", "Dynamic categories, Deal of the Day banners, dish customizer modal, persistent localStorage cart, and Light/Dark theme toggle."),
        ("Live Beverage Studio:", "Interactive builder across Coffee, Smoothies, Fresh Juices, and Tea with real-time add-on pricing."),
        ("Checkout & Loyalty:", "Atomic PDO checkout supporting COD & demo Online Payments (JazzCash, Easypaisa, Card) + loyalty points."),
        ("Dine-In Reservations:", "Automated table allocation matching guest capacity, seating preference, and time-slot availability."),
        ("Dual AI Modules:", "Rule-based ZOVIO AI Food Assistant + Interactive A*/UCS/BFS/DFS Delivery Route Visualizer."),
        ("Admin Suite:", "11 dark-themed management modules for catalog, orders, payments, bookings, tables, and AI analytics."),
    ], font_size=12.5, space_after=7)

    add_framed_image(s3, "01_home_light.png", Inches(6.85), Inches(1.28), Inches(6.05), Inches(5.1),
                     "Live Storefront Homepage (index.php) — Hero Banner, Categories & Deal of the Day")

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 4: PROBLEM STATEMENT & PROJECT OBJECTIVES
    # ══════════════════════════════════════════════════════════════════════════
    s4 = prs.slides.add_slide(blank_layout)
    add_chrome(s4, "2. Problem Statement & Project Objectives", "Bridging operational, intelligent routing, and web security gaps", 4)

    add_card(s4, Inches(0.45), Inches(1.25), Inches(5.9), Inches(5.65), "Key Operational & Technical Problems", C_CHARCOAL)
    add_bullets_box(s4, Inches(0.65), Inches(1.8), Inches(5.5), Inches(4.9), [
        ("Order & Price Errors:", "Manual orders and unverified client-side carts expose restaurants to item mistakes and price tampering."),
        ("Table Overbooking:", "Manual reservation logs fail to check guest capacity vs. active time-slot bookings, causing conflicts."),
        ("Static Drink Menus:", "Coffee and beverage customization (milk, syrup, toppings) is poorly handled by flat menu listings."),
        ("AI Cost & Hallucination:", "External LLM APIs add latency, token bills, and risk recommending out-of-stock dishes."),
        ("Sub-Optimal Dispatch:", "Lack of shortest-path awareness across multi-zone city road networks increases delivery times."),
        ("Security Vulnerabilities:", "Ad hoc PHP sites often lack auth guards, CSRF tokens, IDOR checks, and credential isolation."),
    ], font_size=12.5, space_after=9)

    add_card(s4, Inches(6.55), Inches(1.25), Inches(6.3), Inches(5.65), "Achieved Project Objectives (10 / 10 Complete)", C_CRIMSON)
    obj_tbl = s4.shapes.add_table(11, 3, Inches(6.72), Inches(1.75), Inches(5.96), Inches(4.95)).table
    obj_data = [
        ["ID", "Engineering Objective", "Status"],
        ["OBJ-01", "Dynamic menu, Deal of the Day & persistent cart", "Achieved"],
        ["OBJ-02", "Customer bcrypt auth, dashboard & password reset", "Achieved"],
        ["OBJ-03", "Atomic checkout + server-side price verification", "Achieved"],
        ["OBJ-04", "Conflict-free automated dine-in table allocation", "Achieved"],
        ["OBJ-05", "Live Coffee & Beverage Studio with add-on pricing", "Achieved"],
        ["OBJ-06", "Zero-API deterministic ZOVIO AI food assistant", "Achieved"],
        ["OBJ-07", "AI Route Planner comparing BFS, DFS, UCS & A*", "Achieved"],
        ["OBJ-08", "11-module Admin Management & Analytics Portal", "Achieved"],
        ["OBJ-09", "Auth Guard, CSRF, IDOR & config hardening", "Achieved"],
        ["OBJ-10", "Dark/Light theme persistence & order reviews", "Achieved"],
    ]
    for ri, row in enumerate(obj_data):
        for ci, val in enumerate(row):
            obj_tbl.cell(ri, ci).text = val
    style_table(obj_tbl, [Inches(0.85), Inches(4.15), Inches(0.96)], header_color=C_CHARCOAL, font_size=9.5)

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 5: TOOLS, TECHNOLOGIES & ARCHITECTURE
    # ══════════════════════════════════════════════════════════════════════════
    s5 = prs.slides.add_slide(blank_layout)
    add_chrome(s5, "3. Tools, Technologies & System Architecture", "Four-tier monolithic page-controller and asynchronous JSON API stack", 5)

    add_card(s5, Inches(0.45), Inches(1.25), Inches(5.2), Inches(5.65), "Technology Stack", C_TEAL)
    tech_tbl = s5.shapes.add_table(8, 2, Inches(0.62), Inches(1.78), Inches(4.86), Inches(4.85)).table
    tech_rows = [
        ["Layer / Tool", "Technology & Role"],
        ["Backend", "PHP 8.2.12 (42 files, 0 lint errors)"],
        ["Database", "MariaDB 10.4.32 (InnoDB, 13 tables, PDO)"],
        ["Frontend UI", "HTML5, CSS3, Bootstrap 5.3.3 & Icons 1.11.3"],
        ["Client Logic", "Vanilla ES6+ JS (localStorage, fetch, SVG)"],
        ["Security", "bcrypt, hash_equals CSRF, .htaccess HTTP 403"],
        ["Mail & Server", "XAMPP Apache + zero-dep STARTTLS mailer"],
        ["AI & Search", "Deterministic Regex NLP + Graph Search (A*)"],
    ]
    for ri, row in enumerate(tech_rows):
        for ci, val in enumerate(row):
            tech_tbl.cell(ri, ci).text = val
    style_table(tech_tbl, [Inches(1.5), Inches(3.36)], header_color=C_TEAL, font_size=10.5)

    add_card(s5, Inches(5.9), Inches(1.25), Inches(6.95), Inches(5.65), "Four-Tier System Architecture", C_CHARCOAL)
    tiers = [
        ("1. CLIENT PRESENTATION LAYER", "Bootstrap 5.3.3 UI  •  localStorage Cart  •  Light/Dark Toggle  •  ZOVIO AI Widget  •  SVG Route Map", C_TEAL),
        ("2. APPLICATION & API CONTROLLERS (PHP 8.2)", "Customer Controllers (checkout, reservations)  •  JSON APIs (zovio-ai, ai-route-search)  •  11 Admin Modules", C_BLUE),
        ("3. SECURITY & SHARED SERVICES", "admin/auth.php (Line-1 Guard)  •  includes/csrf.php  •  config/local.php (403)  •  Server Price Verification", C_CRIMSON),
        ("4. DATA PERSISTENCE LAYER (restaurant_db)", "13 Auto-Provisioned InnoDB Tables (utf8mb4)  •  PDO Prepared Statements & Atomic Transactions", C_CHARCOAL),
    ]
    ty = Inches(1.82)
    for idx, (t_hdr, t_sub, t_col) in enumerate(tiers):
        add_rect(s5, Inches(6.15), ty, Inches(6.45), Inches(0.95), C_SOFT_GRAY, border_color=t_col, border_pt=1.5, rounded=True)
        add_rect(s5, Inches(6.15), ty, Inches(6.45), Inches(0.32), t_col)
        add_text_box(s5, Inches(6.28), ty + Inches(0.04), Inches(6.2), Inches(0.25),
                     t_hdr, font_name=FONT_BODY, font_size=11, bold=True, color=C_WHITE)
        add_text_box(s5, Inches(6.28), ty + Inches(0.39), Inches(6.2), Inches(0.48),
                     t_sub, font_name=FONT_BODY, font_size=10.5, color=C_TEXT)
        if idx < 3:
            arr = s5.shapes.add_shape(MSO_SHAPE.DOWN_ARROW, Inches(9.22), ty + Inches(0.99), Inches(0.3), Inches(0.24))
            arr.fill.solid()
            arr.fill.fore_color.rgb = C_CRIMSON
            arr.line.fill.background()
        ty += Inches(1.27)

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 6: DATABASE SCHEMA & ERD OVERVIEW (13 TABLES)
    # ══════════════════════════════════════════════════════════════════════════
    s6 = prs.slides.add_slide(blank_layout)
    add_chrome(s6, "4. Database Design & Entity-Relationship Overview", "13 normalized InnoDB tables auto-provisioned & seeded by config/db.php", 6)

    db_groups = [
        ("Identity & Access (3 Tables)", C_TEAL, [
            ("admins:", "id, username, email, password (bcrypt)"),
            ("users:", "id, name, email, phone, password, loyalty_points"),
            ("password_resets:", "id, email, token_hash, expires_at, used"),
        ]),
        ("Menu, Deals & Beverage Studio (4 Tables)", C_BLUE, [
            ("categories:", "id, name, slug, image_url, display_order, is_active"),
            ("dishes:", "id, FK category_id, name, price, old_price, is_popular"),
            ("deals:", "id, title, original_price, deal_price, valid_until"),
            ("beverage_studio_items:", "id, category (coffee/smoothie/juice/tea), price"),
        ]),
        ("Orders, Payments & Feedback (3 Tables)", C_CRIMSON, [
            ("orders:", "id, FK user_id, order_number, total_amount, payment_method, payment_status, payment_reference, points_earned"),
            ("order_items:", "id, FK order_id, FK dish_id, price, quantity, total_price"),
            ("order_reviews:", "id, FK order_id, FK user_id, rating, food/delivery_rating"),
        ]),
        ("Dine-In Reservations & AI Telemetry (3 Tables)", C_PURPLE, [
            ("restaurant_tables:", "id, table_number, capacity, seating_area, is_active"),
            ("reservations:", "id, FK user_id, FK table_id, booking_reference, date, time, guest_count, status"),
            ("ai_chat_logs:", "id, FK user_id, session_id, query_type, detected_mood, budget_max, recommended_dish_ids"),
        ]),
    ]
    for idx, (g_title, g_col, g_rows) in enumerate(db_groups):
        gx = Inches(0.45) + (idx % 2) * Inches(6.35)
        gy = Inches(1.25) + (idx // 2) * Inches(2.55)
        add_card(s6, gx, gy, Inches(6.1), Inches(2.35), g_title, g_col)
        add_bullets_box(s6, gx + Inches(0.15), gy + Inches(0.48), Inches(5.8), Inches(1.75),
                        g_rows, font_size=11.5, space_after=5)

    # Bottom Integrity Strip
    add_rect(s6, Inches(0.45), Inches(6.32), Inches(12.43), Inches(0.62), C_CHARCOAL, rounded=True)
    add_text_box(s6, Inches(0.65), Inches(6.44), Inches(12.0), Inches(0.38),
                 "Referential Integrity: CASCADE deletes on dishes->categories, order_items->orders, order_reviews->orders  |  SET NULL on reservations->tables  |  DECIMAL(10,2) Monetary Precision",
                 font_name=FONT_BODY, font_size=11.5, bold=True, color=C_GOLD, align=PP_ALIGN.CENTER)

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 7: CORE SYSTEM FLOWCHARTS
    # ══════════════════════════════════════════════════════════════════════════
    s7 = prs.slides.add_slide(blank_layout)
    add_chrome(s7, "5. Core Process Workflows (Flowcharts)", "Server-verified checkout pipeline and automated conflict-free table booking", 7)

    # Left: Order Placement Pipeline
    add_card(s7, Inches(0.45), Inches(1.25), Inches(6.1), Inches(5.65), "A. Order Placement & Payment Verification Flow", C_CRIMSON)
    order_steps = [
        ("1. Cart & Auth Gate", "Customer adds items to localStorage cart -> Auth check (login.php)", C_TEAL),
        ("2. CSRF & Input Validation", "checkout.php checks hash_equals() CSRF token & 03XXXXXXXXX phone", C_BLUE),
        ("3. Server Price Lookup", "Re-verifies prices against dishes, beverage_studio_items & upsells", C_CRIMSON),
        ("4. Payment Branching", "COD (unpaid) OR Online Demo (JazzCash/Easypaisa TID / Card last-4)", C_PURPLE),
        ("5. Atomic PDO Commit", "Inserts orders + order_items, awards Loyalty Points -> order-success.php", C_GREEN),
    ]
    oy = Inches(1.8)
    for idx, (st_t, st_d, st_c) in enumerate(order_steps):
        add_rect(s7, Inches(0.68), oy, Inches(5.64), Inches(0.75), C_SOFT_GRAY, border_color=st_c, border_pt=1.2, rounded=True)
        add_rect(s7, Inches(0.68), oy, Inches(0.14), Inches(0.75), st_c)
        add_text_box(s7, Inches(0.92), oy + Inches(0.06), Inches(5.25), Inches(0.28),
                     st_t, font_name=FONT_BODY, font_size=12, bold=True, color=st_c)
        add_text_box(s7, Inches(0.92), oy + Inches(0.34), Inches(5.25), Inches(0.35),
                     st_d, font_name=FONT_BODY, font_size=10.5, color=C_TEXT)
        if idx < 4:
            a = s7.shapes.add_shape(MSO_SHAPE.DOWN_ARROW, Inches(3.38), oy + Inches(0.77), Inches(0.24), Inches(0.19))
            a.fill.solid()
            a.fill.fore_color.rgb = C_CHARCOAL
            a.line.fill.background()
        oy += Inches(0.99)

    # Right: Table Allocation Pipeline
    add_card(s7, Inches(6.78), Inches(1.25), Inches(6.1), Inches(5.65), "B. Automated Dine-In Table Allocation Flow", C_BLUE)
    res_steps = [
        ("1. Authenticated Booking", "reservations.php enforces login, CSRF token, future date & valid phone", C_TEAL),
        ("2. Conflict Exclusion Query", "Excludes table_ids booked as pending/confirmed at same date & time", C_BLUE),
        ("3. Best-Fit Capacity Match", "Filters active tables with capacity >= guest_count ORDER BY capacity ASC", C_PURPLE),
        ("4. Area Preference & Fallback", "Tries preferred seating area first; falls back to any free seating zone", C_GOLD),
        ("5. Booking Confirmation", "Generates unique RES-YYYY-XXXXX reference -> reservation-success.php", C_GREEN),
    ]
    ry = Inches(1.8)
    for idx, (st_t, st_d, st_c) in enumerate(res_steps):
        add_rect(s7, Inches(7.01), ry, Inches(5.64), Inches(0.75), C_SOFT_GRAY, border_color=st_c, border_pt=1.2, rounded=True)
        add_rect(s7, Inches(7.01), ry, Inches(0.14), Inches(0.75), st_c)
        add_text_box(s7, Inches(7.25), ry + Inches(0.06), Inches(5.25), Inches(0.28),
                     st_t, font_name=FONT_BODY, font_size=12, bold=True, color=C_CHARCOAL)
        add_text_box(s7, Inches(7.25), ry + Inches(0.34), Inches(5.25), Inches(0.35),
                     st_d, font_name=FONT_BODY, font_size=10.5, color=C_TEXT)
        if idx < 4:
            a = s7.shapes.add_shape(MSO_SHAPE.DOWN_ARROW, Inches(9.71), ry + Inches(0.77), Inches(0.24), Inches(0.19))
            a.fill.solid()
            a.fill.fore_color.rgb = C_CHARCOAL
            a.line.fill.background()
        ry += Inches(0.99)

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 8: ZOVIO AI FOOD RECOMMENDATION ENGINE
    # ══════════════════════════════════════════════════════════════════════════
    s8 = prs.slides.add_slide(blank_layout)
    add_chrome(s8, "6. ZOVIO AI Food Recommendation Engine", "Deterministic rule-based & regex NLP assistant grounded in live MySQL inventory", 8)

    add_card(s8, Inches(0.45), Inches(1.25), Inches(5.6), Inches(5.65), "AI Recommendation Pipeline (api/zovio-ai.php)", C_CRIMSON)
    add_bullets_box(s8, Inches(0.65), Inches(1.78), Inches(5.2), Inches(4.95), [
        ("Zero External LLM Dependency:", "100% deterministic PHP engine — zero API fees, instant response, and zero out-of-stock hallucinations."),
        ("Five Interaction Modes:", "Natural Language Chat, 5-Step Guided Wizard, Surprise Me, Smart Budget Combo Builder, and Follow-up Refinements."),
        ("Context-Aware NLP Parsing:", "Extracts mood, max budget (Rs.), spice tolerance, veg/diet cues, and meal timing (Breakfast to Late Night) from local hour."),
        ("Live Catalog Grounding:", "Queries strictly is_available=1 dishes and is_active=1 beverage_studio_items in real time."),
        ("Smart Budget Combo Builder:", "Pairs a main dish + drink/dessert so combined cost fits within the customer's budget with calculated savings."),
        ("Analytics Telemetry:", "Logs every session, detected mood, budget, and recommended dish IDs into ai_chat_logs."),
    ], font_size=12.5, space_after=8)

    add_framed_image(s8, "03_zovio_ai_widget.png", Inches(6.3), Inches(1.28), Inches(6.55), Inches(5.15),
                     "Live ZOVIO AI Floating Widget (zovio-ai.js) — Budget Combo & Quick Reply Chips")

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 9: AI DELIVERY ROUTE PLANNER (SEARCH ALGORITHMS)
    # ══════════════════════════════════════════════════════════════════════════
    s9 = prs.slides.add_slide(blank_layout)
    add_chrome(s9, "7. AI Delivery Route Planner & State-Space Search", "Classical AI search comparison (BFS, DFS, UCS, A*) across 10 Karachi zones", 9)

    add_card(s9, Inches(0.45), Inches(1.25), Inches(5.5), Inches(5.65), "Problem Formulation & Search Algorithms", C_BLUE)
    add_bullets_box(s9, Inches(0.65), Inches(1.78), Inches(5.1), Inches(4.95), [
        ("State-Space Graph:", "10 interconnected Karachi delivery nodes starting from SMCHS (ZOVIO Kitchen Hub)."),
        ("Algorithms Implemented:", "BFS (Breadth-First), DFS (Depth-First), UCS (Uniform-Cost), and A* Informed Search in api/ai-route-search.php."),
        ("Admissible Euclidean Heuristic:", "h(n) = sqrt((x_n - x_goal)^2 + (y_n - y_goal)^2), guaranteed <= true road cost so A* is provably optimal."),
        ("Evaluation Function:", "A* prioritizes frontier nodes by f(n) = g(n) + h(n) (actual km + straight-line estimate)."),
        ("Delivery ETA Formula:", "Estimated time = round(8 + 3.5 * distance_km) minutes (kitchen handoff + transit)."),
        ("Live SVG Animation:", "Interactive rider simulation visualizes node expansion order and final optimal path."),
    ], font_size=12.5, space_after=8)

    add_framed_image(s9, "05_ai_route_planner.png", Inches(6.2), Inches(1.28), Inches(6.65), Inches(5.15),
                     "AI Delivery Route Planner (ai-route-planner.php) — Live Karachi Zone Graph")

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 10: CUSTOMER UI — DARK MODE & BEVERAGE STUDIO
    # ══════════════════════════════════════════════════════════════════════════
    s10 = prs.slides.add_slide(blank_layout)
    add_chrome(s10, "8. Customer Experience: Dark Mode & Beverage Studio", "Theme persistence and interactive real-time beverage customization", 10)

    add_framed_image(s10, "02_home_dark_menu.png", Inches(0.45), Inches(1.28), Inches(6.05), Inches(4.65),
                     "Dark Mode Storefront — Categories, Deals & Popular Dishes")
    add_framed_image(s10, "04_beverage_studio.png", Inches(6.8), Inches(1.28), Inches(6.05), Inches(4.65),
                     "Live Coffee & Beverage Studio (make-beverage.php) — Real-Time Add-on Pricing")

    add_rect(s10, Inches(0.45), Inches(6.25), Inches(12.4), Inches(0.65), C_CHARCOAL, rounded=True)
    add_text_box(s10, Inches(0.65), Inches(6.36), Inches(12.0), Inches(0.42),
                 "UI Highlights: Instant Light/Dark theme persistence via localStorage  •  21 DB-seeded beverages across Coffee, Smoothies, Juices & Tea with server-verified add-on prices",
                 font_name=FONT_BODY, font_size=12, bold=True, color=C_GOLD, align=PP_ALIGN.CENTER)

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 11: CHECKOUT, RESERVATIONS & CUSTOMER PORTAL
    # ══════════════════════════════════════════════════════════════════════════
    s11 = prs.slides.add_slide(blank_layout)
    add_chrome(s11, "9. Checkout, Table Reservations & Customer Portal", "End-to-end authenticated ordering, dining reservations, and loyalty tracking", 11)

    add_framed_image(s11, "06_checkout.png", Inches(0.45), Inches(1.28), Inches(3.95), Inches(3.6),
                     "Checkout (checkout.php)")
    add_framed_image(s11, "07_reservations.png", Inches(4.68), Inches(1.28), Inches(3.95), Inches(3.6),
                     "Reservations (reservations.php)")
    add_framed_image(s11, "08_customer_dashboard.png", Inches(8.91), Inches(1.28), Inches(3.95), Inches(3.6),
                     "Customer Portal (customer-dashboard.php)")

    cards_11 = [
        ("Transactional Checkout", "Server-side price validation, free delivery >= Rs. 1,500, upsell sides, and COD / JazzCash / Easypaisa / Card options.", C_CRIMSON),
        ("Smart Reservations", "Prevents double booking per time slot, matches guest capacity, and supports Indoor, Outdoor, Family & VIP lounges.", C_BLUE),
        ("Customer Portal & Loyalty", "Tracks 6-stage order progress, awards 1 loyalty point per Rs. 10 spent, and hosts verified order reviews.", C_TEAL),
    ]
    for idx, (ct, cd, cc) in enumerate(cards_11):
        cx = Inches(0.45) + idx * Inches(4.23)
        add_card(s11, cx, Inches(5.32), Inches(3.95), Inches(1.6), ct, cc)
        add_text_box(s11, cx + Inches(0.14), Inches(5.78), Inches(3.68), Inches(1.05),
                     cd, font_name=FONT_BODY, font_size=11.5, color=C_TEXT)

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 12: ADMIN MANAGEMENT SUITE
    # ══════════════════════════════════════════════════════════════════════════
    s12 = prs.slides.add_slide(blank_layout)
    add_chrome(s12, "10. Admin Management Suite (11 Modules)", "Dark-themed operational control center with live KPIs and AI analytics", 12)

    add_framed_image(s12, "09_admin_dashboard.png", Inches(0.45), Inches(1.28), Inches(3.95), Inches(3.6),
                     "Admin Overview (admin/index.php)")
    add_framed_image(s12, "10_admin_orders.png", Inches(4.68), Inches(1.28), Inches(3.95), Inches(3.6),
                     "Orders & Payment Verification (admin/orders.php)")
    add_framed_image(s12, "11_admin_ai_analytics.png", Inches(8.91), Inches(1.28), Inches(3.95), Inches(3.6),
                     "ZOVIO AI Analytics (admin/ai-analytics.php)")

    cards_12 = [
        ("Full Catalog & Ops Control", "11 modules: Dashboard, Categories, Dishes, Beverages, Orders, Deals, Reservations, Tables, Reviews, AI Stats, Password.", C_CHARCOAL),
        ("Order & Payment Workflow", "Updates 6-stage fulfillment statuses and verifies online wallet TIDs / payment states via CSRF-protected POST forms.", C_CRIMSON),
        ("AI Telemetry & Menu Sync", "Monitors total AI queries, average customer budget, top moods/cravings, and toggles AI dish eligibility live.", C_PURPLE),
    ]
    for idx, (ct, cd, cc) in enumerate(cards_12):
        cx = Inches(0.45) + idx * Inches(4.23)
        add_card(s12, cx, Inches(5.32), Inches(3.95), Inches(1.6), ct, cc)
        add_text_box(s12, cx + Inches(0.14), Inches(5.78), Inches(3.68), Inches(1.05),
                     cd, font_name=FONT_BODY, font_size=11.5, color=C_TEXT)

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 13: SECURITY HARDENING, TESTING & AI BENCHMARK
    # ══════════════════════════════════════════════════════════════════════════
    s13 = prs.slides.add_slide(blank_layout)
    add_chrome(s13, "11. Security Hardening, Testing & AI Benchmark", "Verified 42-file PHP lint, SEC-01 to SEC-07 regression tests & A* optimality", 13)

    add_card(s13, Inches(0.45), Inches(1.25), Inches(6.25), Inches(5.65), "Verification & Security Regression (SEC-01 to SEC-07)", C_CRIMSON)
    sec_tbl = s13.shapes.add_table(9, 3, Inches(0.62), Inches(1.75), Inches(5.9), Inches(4.95)).table
    sec_rows = [
        ["Check / ID", "Security or Functional Control Verified", "Result"],
        ["PHP Lint", "php -l across all 42 PHP workspace files", "0 Errors"],
        ["SEC-01", "Admin Auth Guard (admin/auth.php on line 1)", "FIXED (302)"],
        ["SEC-02", "Authenticated review ownership (submit-review)", "FIXED (401/405)"],
        ["SEC-03", "Receipt IDOR protection (order & reservation)", "FIXED (302/200)"],
        ["SEC-04", "Server-side price override & fake item block", "FIXED (PASS)"],
        ["SEC-05", "Externalized config/local.php + .htaccess", "403 Protected*"],
        ["SEC-06", "CSRF tokens (hash_equals) & safe redirects", "FIXED (PASS)"],
        ["SEC-07", "GET-to-POST conversion on admin mutations", "FIXED (PASS)"],
    ]
    for ri, row in enumerate(sec_rows):
        for ci, val in enumerate(row):
            sec_tbl.cell(ri, ci).text = val
    style_table(sec_tbl, [Inches(1.05), Inches(3.55), Inches(1.3)], header_color=C_CHARCOAL, font_size=9.8)

    # Right: Native PPTX Chart for A* Benchmark
    add_card(s13, Inches(6.95), Inches(1.25), Inches(5.93), Inches(5.65), "AI Route Search Benchmark (SMCHS -> DHA Ph. 6)", C_BLUE)
    chart_data = CategoryChartData()
    chart_data.categories = ["BFS", "DFS", "UCS", "A* (Optimal)"]
    chart_data.add_series("Route Distance (km)", (11.3, 20.1, 9.4, 9.4))
    chart_data.add_series("Nodes Expanded", (9, 6, 9, 5))

    chart_frame = s13.shapes.add_chart(
        XL_CHART_TYPE.COLUMN_CLUSTERED, Inches(7.1), Inches(1.78), Inches(5.62), Inches(3.65), chart_data
    )
    chart = chart_frame.chart
    chart.has_legend = True
    chart.legend.position = XL_LEGEND_POSITION.BOTTOM
    chart.legend.include_in_layout = True
    chart.legend.font.name = FONT_BODY
    chart.legend.font.size = Pt(10)
    plot = chart.plots[0]
    plot.has_data_labels = True
    plot.data_labels.font.size = Pt(9.5)
    plot.data_labels.font.bold = True
    plot.series[0].format.fill.solid()
    plot.series[0].format.fill.fore_color.rgb = C_CRIMSON
    plot.series[1].format.fill.solid()
    plot.series[1].format.fill.fore_color.rgb = C_BLUE

    add_rect(s13, Inches(7.15), Inches(5.55), Inches(5.52), Inches(1.18), C_SOFT_GRAY, border_color=C_GREEN, border_pt=1.0, rounded=True)
    add_text_box(s13, Inches(7.3), Inches(5.62), Inches(5.22), Inches(1.04),
                 "Key Finding: A* matches UCS's optimal 9.4 km route while expanding 44.4% fewer nodes (5 vs. 9), proving the admissibility and efficiency of the Euclidean heuristic.\n*SEC-05 Note: Live DB admin password rotation remains operator-managed.",
                 font_name=FONT_BODY, font_size=10.5, bold=False, color=C_TEXT)

    # ══════════════════════════════════════════════════════════════════════════
    # SLIDE 14: CONCLUSION, LEARNING OUTCOMES & FUTURE ROADMAP
    # ══════════════════════════════════════════════════════════════════════════
    s14 = prs.slides.add_slide(blank_layout)
    add_chrome(s14, "12. Conclusion & Future Enhancements", "Project summary, engineering outcomes, and production scalability roadmap", 14)

    add_card(s14, Inches(0.45), Inches(1.25), Inches(5.9), Inches(4.5), "Summary & Key Learning Outcomes", C_CHARCOAL)
    add_bullets_box(s14, Inches(0.65), Inches(1.8), Inches(5.5), Inches(3.8), [
        ("10 / 10 Objectives Achieved:", "Delivered ordering, beverage crafting, dine-in booking, AI food curation, route search, and admin analytics."),
        ("Full-Stack Mastery:", "Integrated persistent client state with atomic server-side PDO transactions across 13 MySQL tables."),
        ("Security Engineering:", "Eliminated critical auth bypass, IDOR, CSRF, and client price manipulation vulnerabilities."),
        ("Applied AI:", "Implemented admissible A* search and zero-cost deterministic NLP grounded in live inventory."),
    ], font_size=12.5, space_after=10)

    add_card(s14, Inches(6.58), Inches(1.25), Inches(6.3), Inches(4.5), "Future Enhancements Roadmap", C_TEAL)
    add_bullets_box(s14, Inches(6.78), Inches(1.8), Inches(5.9), Inches(3.8), [
        ("Live Payment Gateways (High):", "Integrate production JazzCash, Easypaisa, and Stripe webhook verification replacing demo mode."),
        ("Automated Alerts (High):", "Connect configured SMTP & SMS gateways for instant order and reservation notifications."),
        ("Hybrid Tool-Calling LLM (Medium):", "Pair conversational LLMs with strict MySQL stock validation for richer multi-turn queries."),
        ("CI Test Suite & Multi-Branch (Medium/Low):", "Add PHPUnit/Playwright regression pipelines and Kitchen Display System (KDS) support."),
    ], font_size=12.5, space_after=10)

    # Thank You Banner
    add_rect(s14, Inches(0.45), Inches(5.98), Inches(12.43), Inches(0.95), C_CRIMSON, rounded=True)
    add_text_box(s14, Inches(0.65), Inches(6.08), Inches(12.0), Inches(0.42),
                 "THANK YOU FOR YOUR ATTENTION  —  QUESTIONS & LIVE DEMO",
                 font_name=FONT_HEAD, font_size=20, bold=True, color=C_WHITE, align=PP_ALIGN.CENTER)
    add_text_box(s14, Inches(0.65), Inches(6.52), Inches(12.0), Inches(0.32),
                 "Manal Razzaq (BIT-25F-042)  •  Amna Rashid (BIT-25F-022)  •  Mehak Chandio (BIT-25F-050)   |   Course: Artificial Intelligence (Sir Maaz)",
                 font_name=FONT_BODY, font_size=11.5, bold=True, color=C_GOLD, align=PP_ALIGN.CENTER)

    prs.save(OUTPUT_PPTX)
    print(f"[OK] Presentation generated: {OUTPUT_PPTX} ({os.path.getsize(OUTPUT_PPTX)} bytes)")


if __name__ == "__main__":
    main()
