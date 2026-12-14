"""
ZOVIO Restaurant Ordering, Dine-In & AI Assistant System
Final Academic Project Report Generator

Formatting Standards:
- Font: Times New Roman (embedded TTF from Windows Fonts)
- Main Headings: 14 pt, Bold
- Body Text: 12 pt
- Line Spacing: 1.5 (18 pt leading for 12 pt body)
- Text Alignment: Justified
- Output Format: PDF (A4)
"""

import datetime
import math
import os

from PIL import Image as PILImage
from reportlab.graphics.charts.barcharts import VerticalBarChart
from reportlab.graphics.shapes import Drawing, String
from reportlab.lib import colors
from reportlab.lib.colors import HexColor, white
from reportlab.lib.enums import TA_CENTER, TA_JUSTIFY, TA_LEFT, TA_RIGHT
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.units import cm
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.pdfmetrics import registerFontFamily
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import (
    BaseDocTemplate,
    Frame,
    Image,
    KeepTogether,
    PageBreak,
    PageTemplate,
    Paragraph,
    Spacer,
    Table,
    TableStyle,
)
from reportlab.platypus.flowables import Flowable

# ─── Register True Times New Roman TTF Fonts ───────────────────────────────────
FONT_DIR = r"C:\Windows\Fonts"
pdfmetrics.registerFont(TTFont("TNR", os.path.join(FONT_DIR, "times.ttf")))
pdfmetrics.registerFont(TTFont("TNR-Bold", os.path.join(FONT_DIR, "timesbd.ttf")))
pdfmetrics.registerFont(TTFont("TNR-Italic", os.path.join(FONT_DIR, "timesi.ttf")))
pdfmetrics.registerFont(TTFont("TNR-BoldItalic", os.path.join(FONT_DIR, "timesbi.ttf")))
registerFontFamily(
    "TNR",
    normal="TNR",
    bold="TNR-Bold",
    italic="TNR-Italic",
    boldItalic="TNR-BoldItalic",
)

# ─── Color Palette (Aligned with ZOVIO Brand Identity) ─────────────────────────
PRIMARY = HexColor("#1a1e24")       # Deep Charcoal Navy
CRIMSON = HexColor("#941a1a")       # ZOVIO Brand Crimson
CRIMSON_DARK = HexColor("#731313")
GOLD = HexColor("#d97706")          # Warm Amber/Gold Accent
GOLD_BRIGHT = HexColor("#fbbf24")
LIGHT_BG = HexColor("#f8f6f3")      # Warm Cream Tint
CODE_BG = HexColor("#161b24")       # Dark Editor Slate
DARK_TEXT = HexColor("#1f2937")
MUTED_TEXT = HexColor("#5b6472")
BORDER = HexColor("#d6d3cd")
ROW_ALT = HexColor("#faf8f5")
TEAL = HexColor("#0f766e")
BLUE = HexColor("#1d4ed8")
GREEN = HexColor("#15803d")
PURPLE = HexColor("#6d28d9")

# ─── Page Geometry (A4) ────────────────────────────────────────────────────────
PAGE_W, PAGE_H = A4
MARGIN_L = 2.54 * cm   # 1 inch
MARGIN_R = 2.54 * cm   # 1 inch
MARGIN_T = 2.4 * cm
MARGIN_B = 2.2 * cm
CONTENT_W = PAGE_W - MARGIN_L - MARGIN_R  # ~451.28 pt

SCREENS_DIR = r"C:\Users\minal\.gemini\antigravity\brain\31b93f2c-a28a-44f9-a530-9417c4f55278\scratch\screens"
LOGO_PATH = r"c:\xampp\htdocs\restaurant_system\uploads\dishes\LOGO.png"
OUTPUT_PATH = r"c:\xampp\htdocs\restaurant_system\ZOVIO_Final_Report.pdf"


# ─── Anchor Tracker for Exact 2-Pass Page Numbers ─────────────────────────────
class AnchorRecorder(Flowable):
    """Zero-height marker that records the exact rendered page number."""

    def __init__(self, kind, key, store):
        super().__init__()
        self.kind = kind
        self.key = key
        self.store = store

    def wrap(self, aW, aH):
        return (0, 0)

    def draw(self):
        self.store[(self.kind, self.key)] = self.canv.getPageNumber()


class HRule(Flowable):
    def __init__(self, color=CRIMSON, thickness=1.2, width=None):
        super().__init__()
        self.color = color
        self.thickness = thickness
        self._w = width

    def wrap(self, aW, aH):
        self.aW = aW
        return (aW, self.thickness + 4)

    def draw(self):
        w = self._w if self._w else self.aW
        self.canv.setStrokeColor(self.color)
        self.canv.setLineWidth(self.thickness)
        self.canv.line(0, 2, w, 2)


class MainHeadingFlowable(Flowable):
    """Main Chapter Heading: strictly 14 pt Bold Times New Roman with accent rule."""

    def __init__(self, text, width=None):
        super().__init__()
        self.text = text
        self._w = width

    def wrap(self, aW, aH):
        self.aW = aW
        return (aW, 28)

    def draw(self):
        c = self.canv
        w = self._w if self._w else self.aW
        # Left vertical crimson bar
        c.setFillColor(CRIMSON)
        c.rect(0, 6, 4, 18, fill=1, stroke=0)
        # 14 pt Bold Times New Roman Main Heading
        c.setFillColor(PRIMARY)
        c.setFont("TNR-Bold", 14)
        c.drawString(12, 10, self.text)
        # Subtle bottom underline
        c.setStrokeColor(CRIMSON)
        c.setLineWidth(1.0)
        c.line(0, 3, w, 3)


class TitlePageFlowable(Flowable):
    """Formal Academic Title Page."""

    def __init__(self, width, height):
        super().__init__()
        self._w = width
        self._h = height

    def wrap(self, aW, aH):
        return (self._w, self._h)

    def draw(self):
        c = self.canv
        w, h = self._w, self._h

        # Outer formal double border
        c.setStrokeColor(CRIMSON)
        c.setLineWidth(2.0)
        c.rect(0, 0, w, h, fill=0, stroke=1)
        c.setStrokeColor(PRIMARY)
        c.setLineWidth(0.6)
        c.rect(6, 6, w - 12, h - 12, fill=0, stroke=1)

        # Top crimson header band
        c.setFillColor(CRIMSON)
        c.rect(6, h - 58, w - 12, 52, fill=1, stroke=0)
        c.setFillColor(white)
        c.setFont("TNR-Bold", 11.5)
        c.drawCentredString(w / 2, h - 29, "DEPARTMENT OF COMPUTER SCIENCE & SOFTWARE ENGINEERING")
        c.setFont("TNR", 10)
        c.drawCentredString(w / 2, h - 45, "Academic Capstone / Semester Final Project Report")

        # Brand Logo (if available)
        logo_y = h - 148
        if os.path.exists(LOGO_PATH):
            try:
                c.drawImage(LOGO_PATH, w / 2 - 34, logo_y, width=68, height=68, mask="auto", preserveAspectRatio=True)
            except Exception:
                pass

        # Project Title
        c.setFillColor(CRIMSON)
        c.setFont("TNR-Bold", 24)
        c.drawCentredString(w / 2, h - 182, "ZOVIO")

        c.setFillColor(PRIMARY)
        c.setFont("TNR-Bold", 15)
        c.drawCentredString(w / 2, h - 208, "Restaurant Ordering, Dine-In & AI Assistant System")

        c.setStrokeColor(GOLD)
        c.setLineWidth(1.5)
        c.line(w * 0.22, h - 222, w * 0.78, h - 222)

        c.setFillColor(MUTED_TEXT)
        c.setFont("TNR-Italic", 12)
        c.drawCentredString(
            w / 2,
            h - 242,
            "Full-Stack Web Application with Rule-Based AI Recommendations & Route Search",
        )

        # Course & Submission Metadata Box
        meta_y = h - 332
        c.setFillColor(LIGHT_BG)
        c.setStrokeColor(BORDER)
        c.setLineWidth(0.8)
        c.roundRect(28, meta_y, w - 56, 72, 4, fill=1, stroke=1)

        meta_rows = [
            ("Course Title:", "Artificial Intelligence"),
            ("Submitted To:", "Sir Maaz"),
            ("Submission Date:", "December 13, 2026"),
        ]
        cy = meta_y + 50
        for lbl, val in meta_rows:
            c.setFillColor(CRIMSON)
            c.setFont("TNR-Bold", 11)
            c.drawString(42, cy, lbl)
            c.setFillColor(DARK_TEXT)
            c.setFont("TNR", 11)
            c.drawString(148, cy, val)
            cy -= 19

        # Group Members Table
        tbl_top = meta_y - 26
        c.setFillColor(PRIMARY)
        c.setFont("TNR-Bold", 12)
        c.drawCentredString(w / 2, tbl_top, "SUBMITTED BY (GROUP MEMBERS)")

        row_h = 24
        tx = 28
        tw = w - 56
        col1 = 48
        col2 = 215
        col3 = tw - col1 - col2

        # Table Header
        hy = tbl_top - 28
        c.setFillColor(PRIMARY)
        c.rect(tx, hy, tw, row_h, fill=1, stroke=0)
        c.setFillColor(white)
        c.setFont("TNR-Bold", 10.5)
        c.drawString(tx + 10, hy + 7, "Sr.")
        c.drawString(tx + col1 + 10, hy + 7, "Student Name")
        c.drawString(tx + col1 + col2 + 10, hy + 7, "Student ID / Roll No.")

        members = [
            ("01", "Manal Razzaq", "BIT-25F-042"),
            ("02", "Amna Rashid", "BIT-25F-022"),
            ("03", "Mehak Chandio", "BIT-25F-050"),
        ]
        ry = hy - row_h
        for idx, (sr, name, sid) in enumerate(members):
            c.setFillColor(ROW_ALT if idx % 2 == 0 else white)
            c.setStrokeColor(BORDER)
            c.setLineWidth(0.5)
            c.rect(tx, ry, tw, row_h, fill=1, stroke=1)
            c.setFillColor(DARK_TEXT)
            c.setFont("TNR", 10.5)
            c.drawString(tx + 12, ry + 7, sr)
            c.setFont("TNR-Bold", 10.5)
            c.drawString(tx + col1 + 10, ry + 7, name)
            c.setFont("TNR", 10.5)
            c.drawString(tx + col1 + col2 + 10, ry + 7, sid)
            ry -= row_h

        # Vertical dividers for member table
        c.setStrokeColor(BORDER)
        c.line(tx + col1, ry + row_h, tx + col1, hy + row_h)
        c.line(tx + col1 + col2, ry + row_h, tx + col1 + col2, hy + row_h)

        # Bottom summary footer inside title border
        c.setFillColor(CRIMSON)
        c.rect(6, 6, w - 12, 34, fill=1, stroke=0)
        c.setFillColor(white)
        c.setFont("TNR-Bold", 10)
        c.drawCentredString(
            w / 2,
            20,
            "ZOVIO Platform  •  PHP 8.2 / MySQL (13 Tables) / Bootstrap 5.3.3 / ZOVIO AI & A* Route Search",
        )


# ─── Vector Diagram 1: System Architecture (Figure 5.1) ───────────────────────
class ArchitectureDiagram(Flowable):
    def __init__(self, width=450, height=325):
        super().__init__()
        self._w = width
        self._h = height

    def wrap(self, aW, aH):
        return (self._w, self._h)

    def draw(self):
        c = self.canv
        w, h = self._w, self._h

        def tier(y, th, title, color, boxes):
            c.setFillColor(HexColor("#f9fafb"))
            c.setStrokeColor(color)
            c.setLineWidth(1.2)
            c.roundRect(0, y, w, th, 5, fill=1, stroke=1)
            # Header strip
            c.setFillColor(color)
            c.roundRect(0, y + th - 18, w, 18, 4, fill=1, stroke=0)
            c.rect(0, y + th - 18, w, 6, fill=1, stroke=0)
            c.setFillColor(white)
            c.setFont("TNR-Bold", 9)
            c.drawString(10, y + th - 13, title)

            # Inner cards
            n = len(boxes)
            pad = 8
            bw = (w - pad * (n + 1)) / n
            bh = th - 28
            for i, (btitle, bsub) in enumerate(boxes):
                bx = pad + i * (bw + pad)
                by = y + 6
                c.setFillColor(white)
                c.setStrokeColor(BORDER)
                c.setLineWidth(0.7)
                c.roundRect(bx, by, bw, bh, 3, fill=1, stroke=1)
                c.setFillColor(PRIMARY)
                c.setFont("TNR-Bold", 8.2)
                c.drawCentredString(bx + bw / 2, by + bh - 14, btitle)
                c.setFillColor(MUTED_TEXT)
                c.setFont("TNR", 7.3)
                lines = bsub.split("\n")
                ly = by + bh - 25
                for ln in lines:
                    c.drawCentredString(bx + bw / 2, ly, ln)
                    ly -= 9.5

        def down_arrow(x, y_top, y_bot, label=""):
            c.setStrokeColor(PRIMARY)
            c.setLineWidth(1.0)
            c.line(x, y_top, x, y_bot + 5)
            c.setFillColor(PRIMARY)
            p = c.beginPath()
            p.moveTo(x, y_bot)
            p.lineTo(x - 3.5, y_bot + 6)
            p.lineTo(x + 3.5, y_bot + 6)
            p.close()
            c.drawPath(p, fill=1, stroke=0)
            if label:
                c.setFillColor(CRIMSON)
                c.setFont("TNR-Italic", 7.5)
                c.drawString(x + 5, (y_top + y_bot) / 2 - 2, label)

        tier(255, 68, "1. CLIENT PRESENTATION LAYER (Browser / Bootstrap 5.3.3)", TEAL, [
            ("Storefront & Cart", "index, category, popular\nlocalStorage (foods_inn_cart)"),
            ("Interactive Studios", "make-beverage.php\nai-route-planner.php (SVG)"),
            ("ZOVIO AI Widget", "zovio-ai.js + CSS\nChat, 5-Step Wizard, Combos"),
            ("Theme & Auth UI", "dark-mode.css + toggle\nlogin, register, dashboard"),
        ])

        down_arrow(w * 0.25, 255, 236, "HTTP GET / POST + CSRF")
        down_arrow(w * 0.72, 255, 236, "fetch() JSON API")

        tier(166, 70, "2. APPLICATION CONTROLLERS & API LAYER (PHP 8.2.12)", BLUE, [
            ("Customer Controllers", "checkout, reservations\nforgot/reset-password"),
            ("JSON API Endpoints", "api/zovio-ai.php, order-status\nai-route-search, submit-review"),
            ("Admin Portal (11 Modules)", "index, orders, dishes, deals\nbeverages, tables, ai-analytics"),
        ])

        down_arrow(w * 0.50, 166, 147, "Auth Guard + CSRF + Server-Side Validation")

        tier(82, 65, "3. SECURITY & SHARED SERVICES LAYER", CRIMSON, [
            ("admin/auth.php", "Session guard on line 1\nof all admin pages"),
            ("includes/csrf.php", "hash_equals() tokens\nsafe_redirect_target()"),
            ("includes/mailer.php", "Zero-dependency SMTP\nSTARTTLS mail client"),
            ("config/local.php", "Externalized DB & SMTP\nHTTP 403 (.htaccess)"),
        ])

        down_arrow(w * 0.50, 82, 63, "PDO Prepared Statements (utf8mb4)")

        tier(0, 63, "4. DATA PERSISTENCE LAYER (MySQL / MariaDB — restaurant_db)", PRIMARY, [
            ("Catalog & Pricing", "categories, dishes, deals\nbeverage_studio_items"),
            ("Orders & Reviews", "orders, order_items\norder_reviews"),
            ("Dine-In & Auth", "restaurant_tables, reservations\nusers, admins, password_resets"),
            ("AI Telemetry", "ai_chat_logs\nMood, budget & dish IDs"),
        ])


# ─── Vector Diagram 2: Complete 13-Table ERD (Figure 5.2) ─────────────────────
class ERDDiagram(Flowable):
    """13-table Entity-Relationship Diagram with dedicated orthogonal routing gutters."""

    def __init__(self, width=450, height=585):
        super().__init__()
        self._w = width
        self._h = height

    def wrap(self, aW, aH):
        return (self._w, self._h)

    def draw(self):
        c = self.canv
        w, h = self._w, self._h

        # Legend bar at top
        c.setFillColor(LIGHT_BG)
        c.setStrokeColor(BORDER)
        c.setLineWidth(0.6)
        c.roundRect(0, h - 22, w, 20, 3, fill=1, stroke=1)
        c.setFont("TNR-Bold", 8)
        c.setFillColor(PRIMARY)
        c.drawString(8, h - 15, "ERD Legend:")
        c.setFillColor(CRIMSON)
        c.drawString(72, h - 15, "PK = Primary Key")
        c.setFillColor(BLUE)
        c.drawString(160, h - 15, "FK = Foreign Key")
        c.setFillColor(DARK_TEXT)
        c.setFont("TNR", 8)
        c.drawString(250, h - 15, "1 : N = One-to-Many Relationship   |   Engine: InnoDB (utf8mb4)")

        def draw_entity(x, y_top, ew, name, cols, hdr_color=PRIMARY):
            row_h = 10.2
            hdr_h = 15
            eh = hdr_h + len(cols) * row_h + 4
            y_bot = y_top - eh
            # Body
            c.setFillColor(white)
            c.setStrokeColor(hdr_color)
            c.setLineWidth(0.8)
            c.rect(x, y_bot, ew, eh, fill=1, stroke=1)
            # Header
            c.setFillColor(hdr_color)
            c.rect(x, y_top - hdr_h, ew, hdr_h, fill=1, stroke=0)
            c.setFillColor(white)
            c.setFont("TNR-Bold", 7.8)
            c.drawCentredString(x + ew / 2, y_top - hdr_h + 4.5, name)
            # Fields
            fy = y_top - hdr_h - 9.5
            for col in cols:
                if col.startswith("PK "):
                    c.setFillColor(CRIMSON)
                    c.setFont("TNR-Bold", 7.1)
                    c.drawString(x + 4, fy, "PK " + col[3:])
                elif col.startswith("FK "):
                    c.setFillColor(BLUE)
                    c.setFont("TNR-Bold", 7.1)
                    c.drawString(x + 4, fy, "FK " + col[3:])
                else:
                    c.setFillColor(DARK_TEXT)
                    c.setFont("TNR", 7.0)
                    c.drawString(x + 4, fy, "    " + col)
                fy -= row_h
            return (x, y_bot, x + ew, y_top, (y_bot + y_top) / 2)

        def ortho(pts, color=MUTED_TEXT, card_start="", card_end=""):
            c.setStrokeColor(color)
            c.setLineWidth(0.9)
            p = c.beginPath()
            p.moveTo(pts[0][0], pts[0][1])
            for px, py in pts[1:]:
                p.lineTo(px, py)
            c.drawPath(p, fill=0, stroke=1)
            # Small dot at start, arrow/crow tick at end
            c.setFillColor(color)
            c.circle(pts[0][0], pts[0][1], 2.0, fill=1, stroke=0)
            ex, ey = pts[-1]
            px0, py0 = pts[-2]
            dx, dy = ex - px0, ey - py0
            if abs(dx) >= abs(dy):
                sx = -1 if dx > 0 else 1
                c.line(ex + sx * 5, ey - 3, ex, ey)
                c.line(ex + sx * 5, ey + 3, ex, ey)
            else:
                sy = -1 if dy > 0 else 1
                c.line(ex - 3, ey + sy * 5, ex, ey)
                c.line(ex + 3, ey + sy * 5, ex, ey)
            c.setFont("TNR-Bold", 6.8)
            c.setFillColor(CRIMSON)
            if card_start:
                sx_off = 3 if pts[1][0] >= pts[0][0] else -9
                sy_off = 3 if pts[1][1] >= pts[0][1] else -9
                c.drawString(pts[0][0] + sx_off, pts[0][1] + sy_off, card_start)
            if card_end:
                if abs(dx) >= abs(dy):
                    ex_off = -10 if dx > 0 else 4
                    ey_off = 3
                else:
                    ex_off = 4
                    ey_off = -9 if dy > 0 else 4
                c.drawString(ex + ex_off, ey + ey_off, card_end)

        # 3 Columns: Col1 x=0..128, Gutter1=128..158, Col2 x=158..290, Gutter2=290..320, Col3 x=320..450
        cw1, cw2, cw3 = 126, 130, 128
        c1x, c2x, c3x = 0, 160, 322

        # Column 1 (Users, Auth, Dining Tables)
        e_admins = draw_entity(c1x, 550, cw1, "admins", [
            "PK id (INT)", "username (UQ)", "email (UQ)", "password (bcrypt)", "created_at"
        ], PRIMARY)

        e_users = draw_entity(c1x, 466, cw1, "users", [
            "PK id (INT)", "name, phone", "email (UQ)", "password (bcrypt)", "loyalty_points", "created_at"
        ], TEAL)

        e_resets = draw_entity(c1x, 368, cw1, "password_resets", [
            "PK id (INT)", "email", "token_hash", "expires_at", "used (TINYINT)"
        ], MUTED_TEXT)

        e_tables = draw_entity(c1x, 282, cw1, "restaurant_tables", [
            "PK id (INT)", "table_number (UQ)", "capacity (INT)", "seating_area", "is_active"
        ], PURPLE)

        e_deals = draw_entity(c1x, 194, cw1, "deals", [
            "PK id (INT)", "title, badge_text", "original_price", "deal_price", "valid_until", "is_active"
        ], GOLD)

        # Column 2 (Transactions & Reservations)
        e_orders = draw_entity(c2x, 550, cw2, "orders", [
            "PK id (INT)", "FK user_id", "order_number (UQ)", "customer_name, phone",
            "delivery_area, address", "subtotal, delivery_fee", "total_amount",
            "payment_method, status", "payment_reference", "points_earned, status"
        ], CRIMSON)

        e_oitems = draw_entity(c2x, 396, cw2, "order_items", [
            "PK id (INT)", "FK order_id", "FK dish_id", "dish_name, image_url",
            "price, quantity", "total_price"
        ], CRIMSON_DARK)

        e_reviews = draw_entity(c2x, 294, cw2, "order_reviews", [
            "PK id (INT)", "FK order_id", "FK user_id", "rating, food_rating",
            "delivery_rating", "feedback_tags, comment"
        ], GREEN)

        e_reserv = draw_entity(c2x, 194, cw2, "reservations", [
            "PK id (INT)", "FK user_id", "FK table_id", "booking_reference (UQ)",
            "reservation_date, time", "guest_count, seating_pref", "status"
        ], PURPLE)

        # Column 3 (Catalog, Beverage Studio, AI Telemetry)
        e_cats = draw_entity(c3x, 550, cw3, "categories", [
            "PK id (INT)", "name, subtitle", "slug (UQ)", "image_url", "display_order, is_active"
        ], BLUE)

        e_dishes = draw_entity(c3x, 456, cw3, "dishes", [
            "PK id (INT)", "FK category_id", "name, description", "price, old_price",
            "tag, image_url", "is_popular, is_available"
        ], BLUE)

        e_bevs = draw_entity(c3x, 350, cw3, "beverage_studio_items", [
            "PK id (INT)", "category (ENUM)", "name, description", "price, image_url", "is_active"
        ], TEAL)

        e_ailogs = draw_entity(c3x, 250, cw3, "ai_chat_logs", [
            "PK id (INT)", "FK user_id", "session_id", "query_type, user_message",
            "detected_mood, budget_max", "meal_timing, pref_category", "recommended_dish_ids"
        ], PRIMARY)

        # ── Clean Orthogonal Relationships in Dedicated Gutters ──
        # 1. users -> orders (Gutter 1 at x=138)
        ortho([(e_users[2], 438), (138, 438), (138, 522), (e_orders[0], 522)], TEAL, "1", "N")

        # 2. users -> order_reviews (Gutter 1 at x=144)
        ortho([(e_users[2], 426), (144, 426), (144, 260), (e_reviews[0], 260)], GREEN, "1", "N")

        # 3. users -> reservations (Gutter 1 at x=150)
        ortho([(e_users[2], 414), (150, 414), (150, 166), (e_reserv[0], 166)], PURPLE, "1", "N")

        # 4. restaurant_tables -> reservations (Gutter 1 at x=134)
        ortho([(e_tables[2], 246), (134, 246), (134, 152), (e_reserv[0], 152)], PURPLE, "1", "N")

        # 5. orders -> order_items (Vertical drop inside Col 2 gutter on right x=298)
        ortho([(e_orders[2], 485), (298, 485), (298, 370), (e_oitems[2], 370)], CRIMSON, "1", "N")

        # 6. orders -> order_reviews (Gutter 2 at x=304)
        ortho([(e_orders[2], 468), (304, 468), (304, 270), (e_reviews[2], 270)], CRIMSON_DARK, "1", "N")

        # 7. categories -> dishes (Gutter 2 at x=315)
        ortho([(e_cats[0], 512), (315, 512), (315, 432), (e_dishes[0], 432)], BLUE, "1", "N")

        # 8. dishes -> order_items (Gutter 2 at x=310)
        ortho([(e_dishes[0], 418), (310, 418), (310, 355), (e_oitems[2], 355)], BLUE, "1", "N")

        # 9. users -> ai_chat_logs (Bottom rail below y=92 so zero box crossings)
        ortho([(e_users[0] + 63, e_users[1]), (e_users[0] + 63, 386), (154, 386), (154, 92), (386, 92), (386, e_ailogs[1])],
              MUTED_TEXT, "1", "N")

        # Footer note on standalone / soft-linked tables
        c.setFillColor(MUTED_TEXT)
        c.setFont("TNR-Italic", 7.5)
        c.drawString(0, 12, "Note: deals, beverage_studio_items, admins, and password_resets operate independently or link logically by email / custom item IDs.")


# ─── Vector Diagram 3: Order & Payment Verification Flowchart (Figure 5.3) ─────
class OrderFlowchart(Flowable):
    def __init__(self, width=450, height=345):
        super().__init__()
        self._w = width
        self._h = height

    def wrap(self, aW, aH):
        return (self._w, self._h)

    def draw(self):
        c = self.canv
        w, h = self._w, self._h

        def pill(cx, cy, bw, bh, text, fill):
            c.setFillColor(fill)
            c.setStrokeColor(fill)
            c.roundRect(cx - bw / 2, cy - bh / 2, bw, bh, bh / 2, fill=1, stroke=0)
            c.setFillColor(white)
            c.setFont("TNR-Bold", 8.2)
            c.drawCentredString(cx, cy - 3, text)

        def proc(cx, cy, bw, bh, text, fill=PRIMARY):
            c.setFillColor(fill)
            c.setStrokeColor(BORDER)
            c.setLineWidth(0.6)
            c.roundRect(cx - bw / 2, cy - bh / 2, bw, bh, 4, fill=1, stroke=1)
            c.setFillColor(white)
            lines = text.split("\n")
            c.setFont("TNR-Bold" if len(lines) == 1 else "TNR", 7.8)
            lh = 9.5
            sy = cy + (len(lines) - 1) * lh / 2 - 2.5
            for i, ln in enumerate(lines):
                if i == 0:
                    c.setFont("TNR-Bold", 7.8)
                else:
                    c.setFont("TNR", 7.4)
                c.drawCentredString(cx, sy - i * lh, ln)

        def diam(cx, cy, dw, dh, text, fill=GOLD):
            c.setFillColor(fill)
            c.setStrokeColor(PRIMARY)
            c.setLineWidth(0.7)
            p = c.beginPath()
            p.moveTo(cx, cy + dh / 2)
            p.lineTo(cx + dw / 2, cy)
            p.lineTo(cx, cy - dh / 2)
            p.lineTo(cx - dw / 2, cy)
            p.close()
            c.drawPath(p, fill=1, stroke=1)
            c.setFillColor(PRIMARY)
            c.setFont("TNR-Bold", 7.5)
            lines = text.split("\n")
            sy = cy + (len(lines) - 1) * 4.2 - 2.5
            for i, ln in enumerate(lines):
                c.drawCentredString(cx, sy - i * 8.5, ln)

        def arrow(pts, label="", lx=0, ly=0):
            c.setStrokeColor(PRIMARY)
            c.setLineWidth(0.9)
            p = c.beginPath()
            p.moveTo(pts[0][0], pts[0][1])
            for x, y in pts[1:]:
                p.lineTo(x, y)
            c.drawPath(p, fill=0, stroke=1)
            ex, ey = pts[-1]
            px, py = pts[-2]
            dx, dy = ex - px, ey - py
            L = math.hypot(dx, dy) or 1
            ux, uy = dx / L, dy / L
            nx, ny = -uy, ux
            c.setFillColor(PRIMARY)
            ah = c.beginPath()
            ah.moveTo(ex, ey)
            ah.lineTo(ex - 5 * ux + 2.5 * nx, ey - 5 * uy + 2.5 * ny)
            ah.lineTo(ex - 5 * ux - 2.5 * nx, ey - 5 * uy - 2.5 * ny)
            ah.close()
            c.drawPath(ah, fill=1, stroke=0)
            if label:
                c.setFillColor(CRIMSON)
                c.setFont("TNR-Bold", 7.3)
                c.drawString(lx, ly, label)

        # Left Spine (x = 125) and Right Branch (x = 345)
        lx, rx = 125, 345
        pill(lx, 326, 130, 20, "START: Customer Visits Menu", TEAL)
        arrow([(lx, 316), (lx, 298)])

        proc(lx, 282, 165, 28, "Browse Dishes / Beverage Studio\nAdd Items to localStorage Cart", BLUE)
        arrow([(lx, 268), (lx, 248)])

        diam(lx, 228, 120, 36, "Session\nAuthenticated?", GOLD)
        arrow([(lx + 60, 228), (rx, 228), (rx, 298)], "No", lx + 68, 232)
        proc(rx, 282, 145, 28, "Redirect to login.php\nSafe Local Redirect Check", CRIMSON)
        arrow([(rx, 268), (rx, 252), (lx + 82, 252), (lx + 82, 282)])

        arrow([(lx, 210), (lx, 190)], "Yes", lx + 6, 198)
        proc(lx, 174, 170, 30, "Submit Checkout Form (checkout.php)\nVerify CSRF Token & Phone Format", PRIMARY)
        arrow([(lx, 159), (lx, 140)])

        diam(lx, 120, 134, 36, "Server Price &\nItem Valid?", GOLD)
        arrow([(lx + 67, 120), (rx, 120), (rx, 159)], "No", lx + 74, 124)
        proc(rx, 174, 145, 28, "Reject Unknown Item or\nOverride to DB Price", CRIMSON_DARK)
        arrow([(rx + 72.5, 174), (rx + 84, 174), (rx + 84, 94), (lx + 6, 94)], "Fixed", rx + 42, 98)

        arrow([(lx, 102), (lx, 82)], "Yes", lx + 6, 91)
        proc(lx, 66, 170, 30, "Calculate Delivery Fee\n(Free >= Rs. 1,500 else Rs. 150)", PRIMARY)
        arrow([(lx + 85, 66), (rx - 62.5, 66)])
        diam(rx, 66, 125, 34, "Payment\nMethod?", GOLD)

        # COD vs Online branches
        proc(rx - 75, 24, 122, 26, "COD: status='unpaid'\nAdmin marks paid on delivery", TEAL)
        proc(rx + 60, 24, 122, 26, "Online: TID/Card Stored\nstatus='pending_verification'", BLUE)
        arrow([(rx - 30, 52), (rx - 75, 52), (rx - 75, 37)], "COD", rx - 65, 54)
        arrow([(rx + 30, 52), (rx + 60, 52), (rx + 60, 37)], "Online", rx + 35, 54)

        proc(lx, 24, 170, 30, "PDO Transaction (orders + order_items)\nAward Loyalty Points -> order-success.php", GREEN)
        arrow([(rx - 136, 24), (lx + 85, 24)])
        arrow([(rx + 60, 11), (rx + 60, 3), (lx, 3), (lx, 9)])


# ─── Vector Diagram 4: Table Reservation Allocation Flowchart (Figure 5.4) ────
class ReservationFlowchart(Flowable):
    def __init__(self, width=450, height=250):
        super().__init__()
        self._w = width
        self._h = height

    def wrap(self, aW, aH):
        return (self._w, self._h)

    def draw(self):
        c = self.canv
        w, h = self._w, self._h

        def box(cx, cy, bw, bh, text, fill, radius=4):
            c.setFillColor(fill)
            c.setStrokeColor(BORDER)
            c.setLineWidth(0.6)
            c.roundRect(cx - bw / 2, cy - bh / 2, bw, bh, radius, fill=1, stroke=1)
            c.setFillColor(white)
            lines = text.split("\n")
            lh = 9.5
            sy = cy + (len(lines) - 1) * lh / 2 - 2.5
            for i, ln in enumerate(lines):
                c.setFont("TNR-Bold" if i == 0 else "TNR", 7.6)
                c.drawCentredString(cx, sy - i * lh, ln)

        def diam(cx, cy, dw, dh, text):
            c.setFillColor(GOLD)
            c.setStrokeColor(PRIMARY)
            c.setLineWidth(0.7)
            p = c.beginPath()
            p.moveTo(cx, cy + dh / 2)
            p.lineTo(cx + dw / 2, cy)
            p.lineTo(cx, cy - dh / 2)
            p.lineTo(cx - dw / 2, cy)
            p.close()
            c.drawPath(p, fill=1, stroke=1)
            c.setFillColor(PRIMARY)
            c.setFont("TNR-Bold", 7.3)
            lines = text.split("\n")
            sy = cy + (len(lines) - 1) * 4.0 - 2.5
            for i, ln in enumerate(lines):
                c.drawCentredString(cx, sy - i * 8.2, ln)

        def arr(pts, lbl="", lx=0, ly=0):
            c.setStrokeColor(PRIMARY)
            c.setLineWidth(0.9)
            p = c.beginPath()
            p.moveTo(pts[0][0], pts[0][1])
            for x, y in pts[1:]:
                p.lineTo(x, y)
            c.drawPath(p, fill=0, stroke=1)
            ex, ey = pts[-1]
            px, py = pts[-2]
            dx, dy = ex - px, ey - py
            L = math.hypot(dx, dy) or 1
            ux, uy = dx / L, dy / L
            nx, ny = -uy, ux
            c.setFillColor(PRIMARY)
            ah = c.beginPath()
            ah.moveTo(ex, ey)
            ah.lineTo(ex - 5 * ux + 2.5 * nx, ey - 5 * uy + 2.5 * ny)
            ah.lineTo(ex - 5 * ux - 2.5 * nx, ey - 5 * uy - 2.5 * ny)
            ah.close()
            c.drawPath(ah, fill=1, stroke=0)
            if lbl:
                c.setFillColor(CRIMSON)
                c.setFont("TNR-Bold", 7.2)
                c.drawString(lx, ly, lbl)

        # Horizontal pipeline + fallback branches (zero overlaps)
        box(72, 224, 126, 22, "START: reservations.php\n(Auth & CSRF Verified)", TEAL, 11)
        arr([(135, 224), (162, 224)])
        box(240, 224, 156, 28, "Input Date, Time Slot,\nGuest Count & Seating Area", BLUE)
        arr([(318, 224), (346, 224)])
        box(396, 224, 100, 28, "Validate Future Date\n& Phone (03XXXXXXXXX)", PRIMARY)

        arr([(396, 210), (396, 186), (225, 186), (225, 172)])
        box(225, 154, 215, 32, "Query restaurant_tables (is_active=1, capacity>=guests)\nNOT IN active bookings (date + time) ORDER BY capacity ASC", PRIMARY)
        arr([(225, 138), (225, 120)])

        diam(225, 98, 130, 36, "Table Free in\nPreferred Area?")
        arr([(290, 98), (332, 98)], "No", 302, 102)
        box(388, 98, 112, 28, "Fallback Query:\nAny Available Seating Area", PURPLE)
        arr([(388, 84), (388, 60), (288, 60), (288, 42)])

        diam(225, 36, 124, 34, "Any Table\nAvailable?")
        arr([(225, 80), (225, 53)], "Yes", 230, 66)

        # Left side: Final Confirmation, Right side: Fully Booked Notice
        arr([(163, 36), (144, 36)], "Yes", 148, 40)
        box(72, 36, 144, 34, "Assign Smallest Fit Table\nGenerate RES-YYYY-XXXXX\nRedirect reservation-success.php", GREEN)

        arr([(287, 36), (332, 36)], "No", 304, 40)
        box(388, 36, 112, 30, "Show Slot Full Error\nSuggest Alternate Slot", CRIMSON)


# ─── Vector Diagram 5: ZOVIO AI & A* Route Flowchart (Figure 5.5) ──────────────
class AIRouteFlowchart(Flowable):
    def __init__(self, width=450, height=300):
        super().__init__()
        self._w = width
        self._h = height

    def wrap(self, aW, aH):
        return (self._w, self._h)

    def draw(self):
        c = self.canv
        w, h = self._w, self._h

        def hdr(x, bw, title, col):
            c.setFillColor(col)
            c.roundRect(x, h - 22, bw, 18, 4, fill=1, stroke=0)
            c.setFillColor(white)
            c.setFont("TNR-Bold", 8.5)
            c.drawCentredString(x + bw / 2, h - 16, title)

        def box(x, cy, bw, bh, text, fill=PRIMARY):
            c.setFillColor(fill)
            c.setStrokeColor(BORDER)
            c.setLineWidth(0.5)
            c.roundRect(x, cy - bh / 2, bw, bh, 4, fill=1, stroke=1)
            c.setFillColor(white)
            lines = text.split("\n")
            lh = 9.0
            sy = cy + (len(lines) - 1) * lh / 2 - 2.5
            for i, ln in enumerate(lines):
                c.setFont("TNR-Bold" if i == 0 else "TNR", 7.4)
                c.drawCentredString(x + bw / 2, sy - i * lh, ln)

        def arr(x, y1, y2, lbl=""):
            c.setStrokeColor(PRIMARY)
            c.setLineWidth(0.8)
            c.line(x, y1, x, y2 + 4)
            c.setFillColor(PRIMARY)
            p = c.beginPath()
            p.moveTo(x, y2)
            p.lineTo(x - 3, y2 + 5)
            p.lineTo(x + 3, y2 + 5)
            p.close()
            c.drawPath(p, fill=1, stroke=0)
            if lbl:
                c.setFillColor(CRIMSON)
                c.setFont("TNR-Italic", 7.0)
                c.drawString(x + 5, (y1 + y2) / 2 - 2, lbl)

        # Center dashed separator
        c.setStrokeColor(BORDER)
        c.setDash([3, 3])
        c.line(w / 2, 4, w / 2, h - 4)
        c.setDash([])

        # Left column: ZOVIO AI Engine
        lx, lw = 8, 202
        hdr(lx, lw, "A. ZOVIO AI RECOMMENDATION ENGINE", CRIMSON)
        ys = [254, 212, 168, 124, 80, 34]
        box(lx, ys[0], lw, 24, "Open AI Widget (zovio-ai.js)\nChat / 5-Step Wizard / Surprise Me / Combo", TEAL)
        arr(lx + lw / 2, ys[0] - 12, ys[1] + 13)
        box(lx, ys[1], lw, 26, "POST JSON -> api/zovio-ai.php\nDetect Meal Timing from Local Hour", BLUE)
        arr(lx + lw / 2, ys[1] - 13, ys[2] + 13)
        box(lx, ys[2], lw, 26, "Fetch Active dishes & beverage_studio_items\nStrictly Available Menu Items Only", PRIMARY)
        arr(lx + lw / 2, ys[2] - 13, ys[3] + 13)
        box(lx, ys[3], lw, 26, "Regex NLP Extraction & Scoring\nMood, Budget Max, Spice, Diet, Follow-ups", PURPLE)
        arr(lx + lw / 2, ys[3] - 13, ys[4] + 13)
        box(lx, ys[4], lw, 26, "Build Smart Budget Combo or Rank Top 4\nPersist Telemetry in ai_chat_logs", PRIMARY)
        arr(lx + lw / 2, ys[4] - 13, ys[5] + 13)
        box(lx, ys[5], lw, 24, "Render Dish Cards in Chat Stream\nOne-Click Add to localStorage Cart", GREEN)

        # Right column: A* Delivery Route Search
        rx, rw = w / 2 + 14, 202
        hdr(rx, rw, "B. AI ROUTE PLANNER (A* / BFS / DFS / UCS)", BLUE)
        box(rx, ys[0], rw, 24, "Select Karachi Goal Zone (ai-route-planner.php)\nInitial State: SMCHS Kitchen Hub", TEAL)
        arr(rx + rw / 2, ys[0] - 12, ys[1] + 13)
        box(rx, ys[1], rw, 26, "GET api/ai-route-search.php?action=search\nLoad 10-Node Weighted Zone Graph", BLUE)
        arr(rx + rw / 2, ys[1] - 13, ys[2] + 13)
        box(rx, ys[2], rw, 26, "Execute BFS, DFS, UCS & A* Search\nCompute Admissible Euclidean Heuristic h(n)", PRIMARY)
        arr(rx + rw / 2, ys[2] - 13, ys[3] + 13)
        box(rx, ys[3], rw, 26, "A* Priority Queue: f(n) = g(n) + h(n)\nExpand Lowest Estimated Total Cost Node", CRIMSON)
        arr(rx + rw / 2, ys[3] - 13, ys[4] + 13)
        box(rx, ys[4], rw, 26, "Compute Path Cost (km) & Delivery ETA\nETA = round(8 + 3.5 * distance_km) min", PRIMARY)
        arr(rx + rw / 2, ys[4] - 13, ys[5] + 13)
        box(rx, ys[5], rw, 24, "Animate SVG Rider Simulation & Metrics\nCompare Nodes Expanded vs. Path Cost", GREEN)


# ─── Algorithm Comparison Bar Chart (Figure 7.1) ──────────────────────────────
def build_algo_chart():
    d = Drawing(430, 195)
    bc = VerticalBarChart()
    bc.x = 45
    bc.y = 32
    bc.height = 135
    bc.width = 340
    bc.data = [
        [11.3, 20.1, 9.4, 9.4],   # Distance (km)
        [9, 6, 9, 5],             # Nodes Expanded
    ]
    bc.strokeColor = BORDER
    bc.valueAxis.valueMin = 0
    bc.valueAxis.valueMax = 24
    bc.valueAxis.valueStep = 4
    bc.valueAxis.labels.fontName = "TNR"
    bc.valueAxis.labels.fontSize = 8.5
    bc.categoryAxis.labels.fontName = "TNR-Bold"
    bc.categoryAxis.labels.fontSize = 9
    bc.categoryAxis.categoryNames = ["BFS", "DFS", "UCS", "A* (Optimal)"]
    bc.bars[0].fillColor = CRIMSON
    bc.bars[1].fillColor = BLUE
    bc.barSpacing = 3
    bc.groupSpacing = 18
    d.add(bc)

    # Chart Legend
    d.add(String(115, 178, "■ Red: Route Cost (km)       ■ Blue: Nodes Expanded",
                 fontName="TNR-Bold", fontSize=8.5, fillColor=PRIMARY))
    return d


# ─── Typography & Helpers ─────────────────────────────────────────────────────
def make_styles():
    return {
        "body": ParagraphStyle(
            "body",
            fontName="TNR",
            fontSize=12,
            leading=18,          # Exact 1.5 line spacing
            alignment=TA_JUSTIFY,
            textColor=DARK_TEXT,
            spaceAfter=7,
        ),
        "bullet": ParagraphStyle(
            "bullet",
            fontName="TNR",
            fontSize=12,
            leading=18,          # Exact 1.5 line spacing
            alignment=TA_JUSTIFY,
            textColor=DARK_TEXT,
            leftIndent=18,
            firstLineIndent=-10,
            spaceAfter=5,
        ),
        "h1": ParagraphStyle(
            "h1",
            fontName="TNR-Bold",
            fontSize=14,         # Exact 14 pt Bold Main Headings
            leading=21,
            alignment=TA_LEFT,
            textColor=PRIMARY,
            spaceBefore=12,
            spaceAfter=6,
        ),
        "h2": ParagraphStyle(
            "h2",
            fontName="TNR-Bold",
            fontSize=12.5,
            leading=19,
            alignment=TA_LEFT,
            textColor=CRIMSON,
            spaceBefore=12,
            spaceAfter=4,
        ),
        "h3": ParagraphStyle(
            "h3",
            fontName="TNR-Bold",
            fontSize=12,
            leading=18,
            alignment=TA_LEFT,
            textColor=PRIMARY,
            spaceBefore=8,
            spaceAfter=3,
        ),
        "caption": ParagraphStyle(
            "caption",
            fontName="TNR-Italic",
            fontSize=10,
            leading=14,
            alignment=TA_CENTER,
            textColor=MUTED_TEXT,
            spaceBefore=4,
            spaceAfter=10,
        ),
        "tbl_title": ParagraphStyle(
            "tbl_title",
            fontName="TNR-Bold",
            fontSize=10.5,
            leading=15,
            alignment=TA_LEFT,
            textColor=PRIMARY,
            spaceBefore=8,
            spaceAfter=3,
        ),
        "code": ParagraphStyle(
            "code",
            fontName="Courier",
            fontSize=8.2,
            leading=11.8,
            alignment=TA_LEFT,
            textColor=HexColor("#e5e7eb"),
            backColor=CODE_BG,
            borderPadding=8,
            spaceBefore=4,
            spaceAfter=2,
        ),
        "toc_row": ParagraphStyle(
            "toc_row",
            fontName="TNR",
            fontSize=11.5,
            leading=18,
            alignment=TA_LEFT,
            textColor=DARK_TEXT,
        ),
    }


def add_main_heading(story, label, styles, anchors, toc_entries):
    toc_entries.append(label)
    story.append(AnchorRecorder("sec", label, anchors))
    story.append(MainHeadingFlowable(label, width=CONTENT_W))
    story.append(Spacer(1, 6))


def add_sub(story, title, styles):
    story.append(Paragraph(title, styles["h2"]))
    story.append(HRule(color=BORDER, thickness=0.6))
    story.append(Spacer(1, 3))


def add_body(story, text, styles):
    story.append(Paragraph(text, styles["body"]))


def add_bullets(story, items, styles):
    for item in items:
        story.append(Paragraph(f"&bull;&nbsp;&nbsp;{item}", styles["bullet"]))
    story.append(Spacer(1, 4))


def add_table(story, title, rows, col_widths, styles, anchors, tbl_entries):
    tbl_entries.append(title)
    p_hdr = ParagraphStyle("th", fontName="TNR-Bold", fontSize=10, leading=13.5, textColor=white, alignment=TA_LEFT)
    p_cell = ParagraphStyle("tc", fontName="TNR", fontSize=10, leading=13.5, textColor=DARK_TEXT, alignment=TA_LEFT)

    data = []
    for ri, row in enumerate(rows):
        data.append([Paragraph(str(cell), p_hdr if ri == 0 else p_cell) for cell in row])

    t = Table(data, colWidths=col_widths, repeatRows=1)
    t.setStyle(
        TableStyle([
            ("BACKGROUND", (0, 0), (-1, 0), PRIMARY),
            ("ROWBACKGROUNDS", (0, 1), (-1, -1), [ROW_ALT, white]),
            ("GRID", (0, 0), (-1, -1), 0.45, BORDER),
            ("LINEBELOW", (0, 0), (-1, 0), 1.2, CRIMSON),
            ("VALIGN", (0, 0), (-1, -1), "MIDDLE"),
            ("TOPPADDING", (0, 0), (-1, -1), 5),
            ("BOTTOMPADDING", (0, 0), (-1, -1), 5),
            ("LEFTPADDING", (0, 0), (-1, -1), 7),
            ("RIGHTPADDING", (0, 0), (-1, -1), 7),
        ])
    )
    block = [
        AnchorRecorder("tbl", title, anchors),
        Paragraph(title, styles["tbl_title"]),
        t,
        Spacer(1, 8),
    ]
    story.append(KeepTogether(block))


def add_figure(story, flowable_or_img, caption, styles, anchors, fig_entries):
    fig_entries.append(caption)
    block = [
        AnchorRecorder("fig", caption, anchors),
        flowable_or_img,
        Paragraph(caption, styles["caption"]),
    ]
    story.append(KeepTogether(block))


def add_screenshot(story, filename, caption, styles, anchors, fig_entries, max_w=CONTENT_W, max_h=240):
    path = os.path.join(SCREENS_DIR, filename)
    if not os.path.exists(path):
        raise FileNotFoundError(f"Missing screenshot: {path}")
    with PILImage.open(path) as im:
        iw, ih = im.size
    scale = min(max_w / iw, max_h / ih)
    dw, dh = iw * scale, ih * scale

    img = Image(path, width=dw, height=dh)
    # Subtle framed container around screenshot
    frame_tbl = Table([[img]], colWidths=[dw + 4])
    frame_tbl.setStyle(
        TableStyle([
            ("BOX", (0, 0), (-1, -1), 0.8, BORDER),
            ("BACKGROUND", (0, 0), (-1, -1), white),
            ("TOPPADDING", (0, 0), (-1, -1), 2),
            ("BOTTOMPADDING", (0, 0), (-1, -1), 2),
            ("LEFTPADDING", (0, 0), (-1, -1), 2),
            ("RIGHTPADDING", (0, 0), (-1, -1), 2),
            ("ALIGN", (0, 0), (-1, -1), "CENTER"),
        ])
    )
    frame_tbl.hAlign = "CENTER"
    add_figure(story, frame_tbl, caption, styles, anchors, fig_entries)


# ─── Page Header & Footer Callbacks ───────────────────────────────────────────
def draw_title_chrome(canvas, doc):
    pass


def draw_body_chrome(canvas, doc):
    canvas.saveState()
    # Top header bar
    canvas.setFillColor(PRIMARY)
    canvas.rect(0, PAGE_H - 26, PAGE_W, 26, fill=1, stroke=0)
    canvas.setFillColor(CRIMSON)
    canvas.rect(0, PAGE_H - 28, PAGE_W, 2, fill=1, stroke=0)
    canvas.setFillColor(white)
    canvas.setFont("TNR-Bold", 9)
    canvas.drawString(MARGIN_L, PAGE_H - 18, "ZOVIO: Restaurant Ordering, Dine-In & AI Assistant System")
    canvas.setFont("TNR-Italic", 8.5)
    canvas.drawRightString(PAGE_W - MARGIN_R, PAGE_H - 18, "Final Project Report")

    # Bottom footer bar
    canvas.setFillColor(LIGHT_BG)
    canvas.rect(0, 0, PAGE_W, 24, fill=1, stroke=0)
    canvas.setStrokeColor(CRIMSON)
    canvas.setLineWidth(0.8)
    canvas.line(0, 24, PAGE_W, 24)
    canvas.setFillColor(MUTED_TEXT)
    canvas.setFont("TNR", 8.5)
    canvas.drawString(MARGIN_L, 8, "ZOVIO Restaurant System  •  Academic Project Documentation")
    canvas.setFont("TNR-Bold", 8.5)
    canvas.drawRightString(PAGE_W - MARGIN_R, 8, f"Page {doc.page}")
    canvas.restoreState()


def build_front_matter_table(entries, kind, anchors, styles):
    p_left = ParagraphStyle("fl", fontName="TNR", fontSize=11, leading=16, textColor=DARK_TEXT, alignment=TA_LEFT)
    p_right = ParagraphStyle("fr", fontName="TNR-Bold", fontSize=11, leading=16, textColor=CRIMSON, alignment=TA_RIGHT)
    rows = []
    for entry in entries:
        pg = anchors.get((kind, entry), "—")
        rows.append([Paragraph(entry, p_left), Paragraph(str(pg), p_right)])
    t = Table(rows, colWidths=[CONTENT_W - 42, 42])
    t.setStyle(
        TableStyle([
            ("LINEBELOW", (0, 0), (-1, -1), 0.3, HexColor("#e5e7eb")),
            ("TOPPADDING", (0, 0), (-1, -1), 3),
            ("BOTTOMPADDING", (0, 0), (-1, -1), 3),
            ("LEFTPADDING", (0, 0), (-1, -1), 2),
            ("RIGHTPADDING", (0, 0), (-1, -1), 2),
            ("VALIGN", (0, 0), (-1, -1), "MIDDLE"),
        ])
    )
    return t


# ─── Full Report Story Builder ────────────────────────────────────────────────
def build_story(anchors=None, toc_list=None, fig_list=None, tbl_list=None):
    styles = make_styles()
    story = []
    if anchors is None:
        anchors = {}
    recorded_toc = []
    recorded_figs = []
    recorded_tbls = []

    # ══════════════════════════════════════════════════════════════════════════
    # TITLE PAGE
    # ══════════════════════════════════════════════════════════════════════════
    frame_h = PAGE_H - MARGIN_T - MARGIN_B - 12
    story.append(TitlePageFlowable(CONTENT_W, frame_h))
    story.append(PageBreak())

    # ══════════════════════════════════════════════════════════════════════════
    # FRONT MATTER: TABLE OF CONTENTS, LIST OF FIGURES, LIST OF TABLES
    # ══════════════════════════════════════════════════════════════════════════
    story.append(MainHeadingFlowable("Table of Contents", width=CONTENT_W))
    story.append(Spacer(1, 6))
    if toc_list:
        story.append(build_front_matter_table(toc_list, "sec", anchors, styles))
    else:
        add_body(story, "(Generating Table of Contents...)", styles)
    story.append(Spacer(1, 14))

    story.append(MainHeadingFlowable("List of Figures", width=CONTENT_W))
    story.append(Spacer(1, 6))
    if fig_list:
        story.append(build_front_matter_table(fig_list, "fig", anchors, styles))
    story.append(PageBreak())

    story.append(MainHeadingFlowable("List of Tables", width=CONTENT_W))
    story.append(Spacer(1, 6))
    if tbl_list:
        story.append(build_front_matter_table(tbl_list, "tbl", anchors, styles))
    story.append(PageBreak())

    # ══════════════════════════════════════════════════════════════════════════
    # 1. INTRODUCTION
    # ══════════════════════════════════════════════════════════════════════════
    add_main_heading(story, "1. Introduction", styles, anchors, recorded_toc)

    add_body(story, (
        "ZOVIO is a comprehensive, full-stack web application designed to modernize end-to-end "
        "restaurant operations through an integrated digital storefront, dine-in table reservation "
        "portal, live beverage customization studio, deterministic artificial intelligence food "
        "recommendation assistant, delivery route planner, and administrative management suite. "
        "Developed on the XAMPP stack using PHP 8.2.12, MySQL/MariaDB via PDO, HTML5, CSS3, "
        "Bootstrap 5.3.3, and Vanilla JavaScript, the platform demonstrates how disciplined "
        "software engineering and security practices can deliver a cohesive commercial-grade "
        "hospitality system without heavy frameworks or paid external APIs."
    ), styles)

    add_sub(story, "1.1 Project Background", styles)
    add_body(story, (
        "The hospitality and food-service sector in urban centers such as Karachi, Pakistan "
        "(spanning commercial and residential zones including SMCHS, PECHS, Bahadurabad, "
        "Shahrah-e-Faisal, Saddar, Clifton, DHA Phases 5 and 6, Gulshan-e-Iqbal, and North "
        "Nazimabad) has undergone a substantial shift toward digital self-service channels. "
        "Modern diners expect immediate menu transparency, customized food and beverage ordering, "
        "frictionless table booking, real-time order tracking, and intelligent meal suggestions "
        "tailored to their mood and budget."
    ), styles)

    add_body(story, (
        "ZOVIO addresses this demand by unifying customer-facing workflows and back-office "
        "restaurant management into a single monolithic PHP page-controller application backed by "
        "a normalized 13-table relational database (<i>restaurant_db</i>). Rather than treating "
        "ordering, reservations, and customer analytics as isolated scripts, ZOVIO shares session "
        "state, centralized CSRF and authentication guards, and live catalog queries across every "
        "subsystem."
    ), styles)

    add_sub(story, "1.2 Scope of the System", styles)
    add_body(story, (
        "The implemented scope spans 42 PHP source files across root customer controllers, JSON "
        "API endpoints, shared security/mail helpers, database auto-provisioning, and an 11-module "
        "dark-themed Admin Management Suite. Key capabilities include persistent <i>localStorage</i> "
        "cart management, Cash on Delivery (COD) and demo-mode Online Payments (JazzCash, "
        "Easypaisa, Debit/Credit Card), loyalty points accrual, automated conflict-free table "
        "allocation, verified post-order customer reviews, a Live Coffee &amp; Beverage Studio, "
        "ZOVIO AI natural-language meal curation, and an interactive A*/UCS/BFS/DFS delivery "
        "route visualizer."
    ), styles)

    story.append(PageBreak())

    # ══════════════════════════════════════════════════════════════════════════
    # 2. PROBLEM STATEMENT
    # ══════════════════════════════════════════════════════════════════════════
    add_main_heading(story, "2. Problem Statement", styles, anchors, recorded_toc)

    add_body(story, (
        "Independent and mid-sized restaurants frequently rely on fragmented workflows—manual "
        "telephone ordering, handwritten reservation ledgers, disconnected social-media menus, "
        "and ad hoc delivery dispatch. These manual or poorly integrated practices create "
        "measurable operational bottlenecks, revenue leakage, and security vulnerabilities:"
    ), styles)

    add_bullets(story, [
        "<b>Order Inaccuracies and Pricing Manipulation:</b> Verbal phone orders and client-trusted web carts are prone to item mix-ups, missing customization notes, and price tampering when cart totals are not verified against authoritative database records on the server.",
        "<b>Double-Booked Dine-In Tables:</b> Without automated capacity matching and time-slot conflict checking, restaurant hosts frequently overbook popular dining hours or underutilize larger tables for small parties.",
        "<b>Lack of Interactive Beverage Customization:</b> Specialty coffee, smoothie, juice, and tea orders require granular base, milk, sweetness, syrup, and topping choices that static menu cards fail to capture accurately.",
        "<b>Choice Overload Without Intelligent Guidance:</b> First-time visitors often struggle to assemble a meal within a strict budget or specific mood, while external generative-AI APIs introduce recurring token costs, network latency, and out-of-stock hallucinations.",
        "<b>Inefficient Delivery Zone Routing:</b> Dispatchers lack transparent visual comparisons between naive hop-based paths and distance-optimal delivery routes across multi-zone city road networks.",
        "<b>Critical Web Security Deficiencies:</b> Academic and small-business PHP applications commonly suffer from missing administrative auth guards, Cross-Site Request Forgery (CSRF), Insecure Direct Object References (IDOR) on receipts, GET-based destructive endpoints, and exposed configuration credentials.",
    ], styles)

    # ══════════════════════════════════════════════════════════════════════════
    # 3. PROJECT OBJECTIVES
    # ══════════════════════════════════════════════════════════════════════════
    add_main_heading(story, "3. Project Objectives", styles, anchors, recorded_toc)

    add_body(story, (
        "To resolve the operational and technical problems identified above, the ZOVIO project "
        "established ten concrete engineering objectives, summarized with their verification "
        "status in Table 3.1."
    ), styles)

    obj_rows = [
        ["Objective ID", "Target Deliverable & Engineering Goal", "Subsystem", "Status"],
        ["OBJ-01", "Dynamic category-driven menu, Deal of the Day, and persistent cart drawer", "Storefront", "Achieved"],
        ["OBJ-02", "Customer registration, bcrypt authentication, dashboard, and session-based password reset", "Customer Portal", "Achieved"],
        ["OBJ-03", "Atomic PDO checkout supporting COD & demo online payments with server-side price validation", "Checkout", "Achieved"],
        ["OBJ-04", "Automated dine-in table allocation with capacity fit, seating preference, and conflict exclusion", "Reservations", "Achieved"],
        ["OBJ-05", "Interactive Live Coffee & Beverage Studio with real-time price calculation and add-ons", "Beverage Studio", "Achieved"],
        ["OBJ-06", "Zero-API deterministic ZOVIO AI food assistant (NLP chat, 5-step wizard, budget combos)", "ZOVIO AI", "Achieved"],
        ["OBJ-07", "Interactive delivery route visualizer comparing BFS, DFS, UCS, and A* search algorithms", "Route Planner", "Achieved"],
        ["OBJ-08", "Full Admin Management Suite covering catalog, orders, payments, bookings, tables, and AI stats", "Admin Portal", "Achieved"],
        ["OBJ-09", "Remediation of OWASP-class risks: Auth Guard, IDOR, CSRF, GET-to-POST, config protection", "Security", "Achieved"],
        ["OBJ-10", "Responsive Light/Dark theme persistence and verified customer order review system", "UI/UX & Feedback", "Achieved"],
    ]
    add_table(story, "Table 3.1: Project Objectives and Completion Matrix", obj_rows,
              [2.2 * cm, 7.8 * cm, 3.0 * cm, 2.3 * cm], styles, anchors, recorded_tbls)

    story.append(PageBreak())

    # ══════════════════════════════════════════════════════════════════════════
    # 4. TOOLS AND TECHNOLOGIES
    # ══════════════════════════════════════════════════════════════════════════
    add_main_heading(story, "4. Tools and Technologies", styles, anchors, recorded_toc)

    add_body(story, (
        "ZOVIO was engineered with a lightweight, dependency-minimal technology stack chosen for "
        "reliability, rapid local deployment on Windows/XAMPP, and zero external runtime fees."
    ), styles)

    add_sub(story, "4.1 Server-Side & Database Technologies", styles)
    be_rows = [
        ["Component", "Version / Specification", "Architectural Role in ZOVIO"],
        ["PHP", "8.2.12 (ZTS x64)", "Server-side page controllers, JSON APIs, session auth, and business logic"],
        ["MariaDB / MySQL", "10.4.32-MariaDB (InnoDB)", "Relational storage (restaurant_db, 13 tables, utf8mb4_unicode_ci)"],
        ["PHP PDO", "Native Extension", "Prepared statements preventing SQL injection and atomic transactions"],
        ["Apache HTTP Server", "XAMPP Bundled", "HTTP request serving and config/.htaccess directory access control"],
        ["Custom SMTP Mailer", "includes/mailer.php", "Zero-dependency TCP/STARTTLS email helper for optional notifications"],
    ]
    add_table(story, "Table 4.1: Server-Side and Database Stack", be_rows,
              [3.8 * cm, 4.2 * cm, 7.3 * cm], styles, anchors, recorded_tbls)

    add_sub(story, "4.2 Frontend, UI/UX & Visualization Libraries", styles)
    fe_rows = [
        ["Technology", "Version / Source", "Application Usage"],
        ["HTML5 & CSS3", "Standard + custom CSS", "Semantic markup, responsive layouts, dark-mode.css, zovio-ai.css"],
        ["Bootstrap", "5.3.3 (jsDelivr CDN)", "Grid system, modals, offcanvas cart drawer, forms, and alert banners"],
        ["Bootstrap Icons", "1.11.3 (jsDelivr CDN)", "Consistent vector iconography across customer and admin interfaces"],
        ["Vanilla JavaScript", "ES6+ (Zero Framework)", "Persistent localStorage cart, fetch() API calls, SVG route animation, theme toggle"],
        ["Google Fonts", "Inter, Bebas Neue, Bricolage", "Modern display and body typography across storefront and admin pages"],
    ]
    add_table(story, "Table 4.2: Frontend and UI Technologies", fe_rows,
              [3.8 * cm, 4.2 * cm, 7.3 * cm], styles, anchors, recorded_tbls)

    story.append(PageBreak())
    add_sub(story, "4.3 Development, Testing & Reporting Environment", styles)
    dev_rows = [
        ["Tool", "Purpose in Project Lifecycle"],
        ["XAMPP Control Panel", "Local Apache + MariaDB server orchestration on Windows"],
        ["PHP CLI (php -l)", "Static syntax verification across all 42 PHP source files"],
        ["Microsoft Edge CDP", "Headless browser verification, DOM checks, and live UI screenshot capture"],
        ["VS Code", "Primary IDE for PHP, SQL, JavaScript, and CSS authoring"],
        ["Python 3.14 + ReportLab", "Automated typesetting and generation of this PDF report with vector diagrams"],
    ]
    add_table(story, "Table 4.3: Development and Verification Tooling", dev_rows,
              [5.0 * cm, 10.3 * cm], styles, anchors, recorded_tbls)

    story.append(PageBreak())

    # ══════════════════════════════════════════════════════════════════════════
    # 5. METHODOLOGY
    # ══════════════════════════════════════════════════════════════════════════
    add_main_heading(story, "5. Methodology", styles, anchors, recorded_toc)

    add_body(story, (
        "The ZOVIO system was designed and delivered through a structured, iterative engineering "
        "methodology organized into six traceable phases (Phases 0 through 5). Each phase "
        "produced concrete architectural, security, or verification artifacts before advancing."
    ), styles)

    phase_rows = [
        ["Phase", "Focus Area", "Key Deliverables & Outcomes"],
        ["Phase 0", "Discovery & Analysis", "Static inspection of controllers, schema mapping, and capability inventory"],
        ["Phase 1", "Role & Governance", "Defined 8 specialist engineering specifications in docs/agents/"],
        ["Phase 2", "System Documentation", "Architecture, schema, API specs, design system, and operations guides"],
        ["Phase 3", "Security Audit", "Identified 7 vulnerabilities (SEC-01 to SEC-07) and built threat model"],
        ["Phase 4", "Live Smoke Testing", "Verified XAMPP runtime, 42-file PHP lint, AI engine, and browser console"],
        ["Phase 5", "Hardening & Features", "Remediated SEC-01..07; added Deals, Loyalty Points, Online Demo Pay, Route AI"],
    ]
    add_table(story, "Table 5.1: Iterative Development Phases", phase_rows,
              [2.0 * cm, 4.0 * cm, 9.3 * cm], styles, anchors, recorded_tbls)

    add_sub(story, "5.1 System Architecture Design", styles)
    add_body(story, (
        "ZOVIO employs a four-tier monolithic page-controller architecture (Figure 5.1). Root "
        "PHP scripts act as cohesive HTTP controllers: validating sessions and CSRF tokens at "
        "the top, executing parameterized PDO queries in the middle, and rendering responsive "
        "Bootstrap views below. Asynchronous modules—specifically the ZOVIO AI Assistant and the "
        "AI Route Planner—communicate via JSON over <i>fetch()</i> with dedicated endpoints in "
        "<i>api/</i>, decoupling rich client interactivity from page reloads."
    ), styles)

    add_figure(
        story,
        ArchitectureDiagram(width=CONTENT_W, height=325),
        "Figure 5.1: ZOVIO Four-Tier Monolithic Page-Controller and API System Architecture",
        styles, anchors, recorded_figs
    )

    story.append(PageBreak())

    add_sub(story, "5.2 Database Design & Entity-Relationship Diagram (ERD)", styles)
    add_body(story, (
        "The persistence tier is auto-provisioned by <i>config/db.php</i> using InnoDB tables "
        "with <i>utf8mb4</i> encoding and strict <i>DECIMAL(10,2)</i> monetary columns to avoid "
        "floating-point rounding drift. On initial deployment, <i>config/db.php</i> creates the "
        "<i>restaurant_db</i> schema and seeds default records (1 admin account, 8 dining tables, "
        "21 beverage items across four categories, 2 promotional deals, and sample reviews). "
        "Figure 5.2 illustrates all 13 tables, primary/foreign keys, and cardinalities."
    ), styles)

    add_figure(
        story,
        ERDDiagram(width=CONTENT_W, height=585),
        "Figure 5.2: Complete Entity-Relationship Diagram (ERD) of restaurant_db (13 Tables)",
        styles, anchors, recorded_figs
    )

    story.append(PageBreak())

    add_sub(story, "5.3 Core Process Modeling (System Flowcharts)", styles)
    add_body(story, (
        "To ensure deterministic behavior across transactional, reservation, and AI workflows, "
        "each core process was modeled prior to implementation. Figure 5.3 details the customer "
        "ordering pipeline, including session enforcement, CSRF validation, server-side price "
        "re-computation, COD vs. Online Payment handling, and atomic database persistence."
    ), styles)

    add_figure(
        story,
        OrderFlowchart(width=CONTENT_W, height=345),
        "Figure 5.3: Customer Order Placement, Price Verification, and Payment Flowchart",
        styles, anchors, recorded_figs
    )

    add_body(story, (
        "Figure 5.4 models the automated dine-in table allocation algorithm in "
        "<i>reservations.php</i>. The system enforces future-date and phone validation, searches "
        "for the smallest active table meeting the guest capacity in the customer's preferred "
        "seating zone (excluding tables already holding pending or confirmed bookings for the "
        "same date and time slot), and falls back to any available seating zone before "
        "confirming a unique <i>RES-YYYY-XXXXX</i> reference."
    ), styles)

    add_figure(
        story,
        ReservationFlowchart(width=CONTENT_W, height=250),
        "Figure 5.4: Automated Dine-In Table Allocation and Conflict-Detection Flowchart",
        styles, anchors, recorded_figs
    )

    story.append(PageBreak())

    add_body(story, (
        "Figure 5.5 presents the dual artificial intelligence workflows: the ZOVIO AI Food "
        "Recommendation Engine (left) and the AI Delivery Route Planner (right). Notice that "
        "both pipelines operate deterministically against local system data—live MySQL menu "
        "tables for meal recommendations and a 10-zone weighted Karachi road graph for pathfinding."
    ), styles)

    add_figure(
        story,
        AIRouteFlowchart(width=CONTENT_W, height=300),
        "Figure 5.5: ZOVIO AI Recommendation Engine (Left) and A* Delivery Route Search (Right) Flowcharts",
        styles, anchors, recorded_figs
    )

    add_sub(story, "5.4 Security-First Engineering Methodology", styles)
    add_body(story, (
        "Security controls were audited against OWASP web risks and verified through negative "
        "HTTP testing. Every state-changing POST endpoint requires a timing-safe CSRF token "
        "(<i>hash_equals</i>); all administrative pages include <i>admin/auth.php</i> on line 1 "
        "prior to any request handling; receipt and review endpoints enforce strict ownership "
        "checks; and database credentials reside in gitignored <i>config/local.php</i> protected "
        "from direct HTTP retrieval via <i>config/.htaccess</i>."
    ), styles)

    story.append(PageBreak())

    # ══════════════════════════════════════════════════════════════════════════
    # 6. PRACTICAL IMPLEMENTATION
    # ══════════════════════════════════════════════════════════════════════════
    add_main_heading(story, "6. Practical Implementation", styles, anchors, recorded_toc)

    add_sub(story, "6.1 Application File & Module Organization", styles)
    add_body(story, (
        "The codebase comprises 42 PHP files organized cleanly into customer controllers, "
        "JSON APIs, shared security/UI includes, database configuration, and an 11-module "
        "admin portal. Table 6.1 summarizes the primary files and responsibilities."
    ), styles)

    file_rows = [
        ["Path / Module", "Implemented Functionality"],
        ["index.php, category.php, popular-dishes.php", "Storefront, category carousel, Deal of the Day, dish customizer modal, cart drawer"],
        ["make-beverage.php", "Live Coffee & Beverage Studio backed by beverage_studio_items (coffee/smoothie/juice/tea)"],
        ["checkout.php, order-success.php", "Server-verified transactional checkout (COD & demo online pay) and 6-stage receipt"],
        ["reservations.php, reservation-success.php", "Automated table allocation with conflict exclusion and booking confirmation"],
        ["login.php, register.php, forgot-password.php, reset-password.php", "Bcrypt auth, safe redirect validation, and 15-min session password recovery"],
        ["customer-dashboard.php, submit-review.php", "Order/reservation history, loyalty points, pending cancellation, and verified reviews"],
        ["api/zovio-ai.php, includes/zovio-ai-widget.php", "Deterministic NLP food assistant, 5-step wizard, budget combos, and ai_chat_logs"],
        ["ai-route-planner.php, api/ai-route-search.php", "10-zone Karachi delivery graph visualizing BFS, DFS, UCS, and A* search"],
        ["config/db.php, config/local.php, config/.htaccess", "Auto-provisioning of 13 tables, initial seeding, and HTTP-403 credential isolation"],
        ["includes/csrf.php, admin/auth.php", "Timing-safe CSRF protection, safe_redirect_target(), and centralized admin guard"],
        ["admin/*.php (11 modules)", "Dashboard, Categories, Dishes, Beverages, Orders, Deals, Reservations, Tables, Reviews, AI Stats, Password"],
    ]
    add_table(story, "Table 6.1: ZOVIO Codebase Module Inventory (42 PHP Files)", file_rows,
              [5.8 * cm, 9.5 * cm], styles, anchors, recorded_tbls)

    add_sub(story, "6.2 Server-Side Price Verification & Atomic Checkout", styles)
    add_body(story, (
        "A critical implementation safeguard in <i>checkout.php</i> prevents client-side price "
        "tampering in <i>localStorage</i> carts. Before inserting an order, the server inspects "
        "each cart item ID: standard dishes are validated against <i>dishes</i>, beverage studio "
        "items (<i>custom_bev_*</i> and <i>custom_*</i>) are re-priced from "
        "<i>beverage_studio_items</i> plus canonical add-on costs, and upsell sides "
        "(<i>side_*</i>) are matched against server-defined prices. All inserts execute inside a "
        "PDO transaction, followed by loyalty point accrual (1 point per Rs. 10 spent)."
    ), styles)

    code_checkout = (
        "$pdo-&gt;beginTransaction();<br/>"
        "$dish_stmt = $pdo-&gt;prepare(\"SELECT id, name, price, image_url FROM dishes WHERE id = ?\");<br/>"
        "foreach ($cart_items as $item) {<br/>"
        "&nbsp;&nbsp;$dish_stmt-&gt;execute([$dish_id]);<br/>"
        "&nbsp;&nbsp;$db_dish = $dish_stmt-&gt;fetch();<br/>"
        "&nbsp;&nbsp;$base_price = (float)$db_dish['price'];<br/>"
        "&nbsp;&nbsp;$item_price = ($submitted_price &gt;= $base_price) ? $submitted_price : $base_price;<br/>"
        "&nbsp;&nbsp;$subtotal += ($item_price * $qty);<br/>"
        "}<br/>"
        "$delivery_fee = ($subtotal &gt;= 1500) ? 0.00 : 150.00;<br/>"
        "$pdo-&gt;commit();"
    )
    add_figure(story, Paragraph(code_checkout, styles["code"]),
               "Figure 6.1: Transactional Checkout and Server-Side Price Validation (checkout.php)",
               styles, anchors, recorded_figs)

    add_sub(story, "6.3 Security Guards: CSRF, Safe Redirects & Admin Auth", styles)
    add_body(story, (
        "Every administrative controller includes <i>admin/auth.php</i> on line 1, redirecting "
        "unauthenticated requests immediately before any database or POST handler runs. "
        "<i>includes/csrf.php</i> issues 256-bit random session tokens verified via "
        "<i>hash_equals()</i> and filters login redirects through <i>safe_redirect_target()</i> "
        "to block open-redirect attacks."
    ), styles)

    code_csrf = (
        "function verify_csrf_token(?string $token): bool {<br/>"
        "&nbsp;&nbsp;if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') return false;<br/>"
        "&nbsp;&nbsp;return hash_equals($_SESSION['csrf_token'], $token);<br/>"
        "}<br/>"
        "function safe_redirect_target(?string $target, string $default = 'customer-dashboard.php'): string {<br/>"
        "&nbsp;&nbsp;if (preg_match('/[\\r\\n\\\\\\\\]/', $target) || strpos($target, '//') === 0) return $default;<br/>"
        "&nbsp;&nbsp;if (!preg_match('/^[a-zA-Z0-9_\\/-]+\\.php(\\?[a-zA-Z0-9_=&amp;%+-]*)?$/', $target)) return $default;<br/>"
        "&nbsp;&nbsp;return $target;<br/>"
        "}"
    )
    add_figure(story, Paragraph(code_csrf, styles["code"]),
               "Figure 6.2: Timing-Safe CSRF Validation and Open-Redirect Whitelisting (includes/csrf.php)",
               styles, anchors, recorded_figs)

    add_sub(story, "6.4 ZOVIO AI Recommendation Engine & A* Route Search", styles)
    add_body(story, (
        "The ZOVIO AI endpoint (<i>api/zovio-ai.php</i>) constructs a live catalog from "
        "available <i>dishes</i> and active <i>beverage_studio_items</i>, detects meal timing "
        "from the user's local hour, parses natural-language mood, spice, diet, and budget cues, "
        "and builds Smart Budget Combos (e.g., pairing a main dish with a drink or dessert "
        "within budget). Complementing this, <i>api/ai-route-search.php</i> models 10 Karachi "
        "zones and compares Breadth-First Search (BFS), Depth-First Search (DFS), Uniform-Cost "
        "Search (UCS), and A* Search using an admissible Euclidean heuristic."
    ), styles)

    code_astar = (
        "function euclideanHeuristic(array $nodes, string $a, string $b): float {<br/>"
        "&nbsp;&nbsp;$dx = $nodes[$a]['x'] - $nodes[$b]['x'];<br/>"
        "&nbsp;&nbsp;$dy = $nodes[$a]['y'] - $nodes[$b]['y'];<br/>"
        "&nbsp;&nbsp;return round(sqrt($dx * $dx + $dy * $dy), 2); // Admissible: h(n) &lt;= true cost<br/>"
        "}<br/>"
        "function estimateDeliveryMinutes(float $distanceKm): int {<br/>"
        "&nbsp;&nbsp;return (int)round(8 + ($distanceKm * 3.5)); // 8 min kitchen handoff + 3.5 min/km<br/>"
        "}"
    )
    add_figure(story, Paragraph(code_astar, styles["code"]),
               "Figure 6.3: Admissible Euclidean Heuristic and Delivery ETA Estimator (api/ai-route-search.php)",
               styles, anchors, recorded_figs)

    add_sub(story, "6.5 Live Application Screenshots", styles)
    add_body(story, (
        "Figures 6.4 through 6.14 present live screenshots captured from the running ZOVIO "
        "application (PHP 8.2.12 + MariaDB 10.4.32), showcasing both customer-facing workflows "
        "and the dark-themed administrative management suite."
    ), styles)

    add_screenshot(story, "01_home_light.png",
                   "Figure 6.4: Customer Storefront Homepage in Light Mode (index.php)",
                   styles, anchors, recorded_figs, max_h=235)
    add_screenshot(story, "02_home_dark_menu.png",
                   "Figure 6.5: Storefront Categories, Deals, and Popular Items in Dark Mode (index.php)",
                   styles, anchors, recorded_figs, max_h=235)

    story.append(PageBreak())

    add_screenshot(story, "03_zovio_ai_widget.png",
                   "Figure 6.6: ZOVIO AI Food Assistant Widget Displaying Budget Recommendations (zovio-ai.js)",
                   styles, anchors, recorded_figs, max_h=245)
    add_screenshot(story, "04_beverage_studio.png",
                   "Figure 6.7: Live Coffee and Beverage Crafting Studio with Real-Time Pricing (make-beverage.php)",
                   styles, anchors, recorded_figs, max_h=245)

    story.append(PageBreak())

    add_screenshot(story, "05_ai_route_planner.png",
                   "Figure 6.8: AI Delivery Route Planner and State-Space Graph Visualizer (ai-route-planner.php)",
                   styles, anchors, recorded_figs, max_h=245)
    add_screenshot(story, "06_checkout.png",
                   "Figure 6.9: Authenticated Checkout Page with Upsell Sides and Payment Selector (checkout.php)",
                   styles, anchors, recorded_figs, max_h=245)

    story.append(PageBreak())

    add_screenshot(story, "07_reservations.png",
                   "Figure 6.10: Dine-In Table Reservation Portal and Operating Hours Policy (reservations.php)",
                   styles, anchors, recorded_figs, max_h=245)
    add_screenshot(story, "08_customer_dashboard.png",
                   "Figure 6.11: Customer Account Portal Displaying Loyalty Points and Order Tabs (customer-dashboard.php)",
                   styles, anchors, recorded_figs, max_h=245)

    story.append(PageBreak())

    add_screenshot(story, "09_admin_dashboard.png",
                   "Figure 6.12: Admin Management Suite — Overview Dashboard (admin/index.php)",
                   styles, anchors, recorded_figs, max_h=235)
    add_screenshot(story, "10_admin_orders.png",
                   "Figure 6.13: Admin Live Food Orders and Payment Verification View (admin/orders.php)",
                   styles, anchors, recorded_figs, max_h=235)

    story.append(PageBreak())

    add_screenshot(story, "11_admin_ai_analytics.png",
                   "Figure 6.14: Admin ZOVIO AI Recommendation Statistics and Mood/Craving Analytics (admin/ai-analytics.php)",
                   styles, anchors, recorded_figs, max_h=250)

    story.append(PageBreak())

    # ══════════════════════════════════════════════════════════════════════════
    # 7. RESULTS AND DISCUSSION
    # ══════════════════════════════════════════════════════════════════════════
    add_main_heading(story, "7. Results and Discussion", styles, anchors, recorded_toc)

    add_sub(story, "7.1 Static Lint & Functional Verification Results", styles)
    add_body(story, (
        "All PHP source files in the workspace were verified with the PHP 8.2.12 CLI syntax "
        "checker (<i>php -l</i>), yielding <b>42 PHP files checked and 0 syntax errors</b>. "
        "Runtime functional checks documented in the project testing log confirmed responsive "
        "rendering across customer storefronts, persistent cart updates, Light/Dark theme "
        "switching, ZOVIO AI combo generation, and full admin module navigation with zero "
        "JavaScript console errors or failed asset requests."
    ), styles)

    func_rows = [
        ["Verification Area", "Executed Check", "Observed Result", "Status"],
        ["PHP Syntax Lint", "php -l across entire workspace", "TOTAL_PHP_FILES=42, SYNTAX_ERRORS=0", "PASS"],
        ["Database Provisioning", "PDO connection to restaurant_db", "All 13 tables created & auto-seeded cleanly", "PASS"],
        ["Customer Storefront", "HTTP 200 & DOM rendering check", "index, category, popular, make-beverage, login, register", "PASS"],
        ["Theme & Cart Drawer", "Theme toggle + customizer add-to-cart", "data-theme toggled; badge & Rs. 590 subtotal updated", "PASS"],
        ["ZOVIO AI Engine", "POST api/zovio-ai.php combo query", "HTTP 200 JSON combo (Rs. 980 / Rs. 1000) logged in DB", "PASS"],
        ["Admin Portal Modules", "Authenticated GET across admin pages", "HTTP 200 across dashboard, CRUD, orders, & AI analytics", "PASS"],
    ]
    add_table(story, "Table 7.1: Static Syntax and Functional Verification Summary", func_rows,
              [3.5 * cm, 4.4 * cm, 5.6 * cm, 1.8 * cm], styles, anchors, recorded_tbls)

    add_sub(story, "7.2 Security Regression Testing Results", styles)
    add_body(story, (
        "All seven security controls (SEC-01 through SEC-07) audited in "
        "<i>docs/security/SECURITY_AUDIT.md</i> were evaluated via targeted HTTP regression "
        "probes. Six vulnerabilities are fully remediated and verified, while SEC-05 is "
        "hardened at the code/configuration level (with live admin password rotation remaining "
        "user-operated via database/admin change-password)."
    ), styles)

    sec_rows = [
        ["Control", "Vulnerability / Attack Vector", "Verified HTTP / Runtime Behavior", "Posture"],
        ["SEC-01", "Unauthenticated GET/POST to admin pages", "All 9 admin pages return 302 -> admin/login.php", "FIXED"],
        ["SEC-02", "Unauthenticated POST / GET submit-review.php", "Returns HTTP 401 JSON (POST) and HTTP 405 (GET)", "FIXED"],
        ["SEC-03", "IDOR on order-success.php & reservation-success.php", "Unauthenticated returns 302 -> login.php; owner/admin 200", "FIXED"],
        ["SEC-04", "Tampered price=1 on dishes, beverages, upsells, fake ID", "Overridden to canonical DB/catalog prices; fake ID rejected", "FIXED"],
        ["SEC-05", "Public creds in login.php & exposed config files", "HTML comment removed; config/local.php returns HTTP 403", "PARTIAL*"],
        ["SEC-06", "Missing CSRF token & https://evil.com redirect", "CSRF rejected; external redirect falls back to dashboard", "FIXED"],
        ["SEC-07", "GET admin/ai-analytics.php?toggle_dish=1", "Returns HTTP 200 with zero database state mutation", "FIXED"],
    ]
    add_table(story, "Table 7.2: Security Audit and Regression Test Results (SEC-01 to SEC-07)", sec_rows,
              [1.8 * cm, 4.7 * cm, 6.7 * cm, 2.1 * cm], styles, anchors, recorded_tbls)

    add_body(story, (
        "<i>*Note on SEC-05:</i> Code and configuration hardening (removing HTML credential "
        "comments, moving database credentials to gitignored <i>config/local.php</i>, enforcing "
        "Apache <i>403 Forbidden</i> via <i>config/.htaccess</i>, and removing static seeder "
        "passwords) is verified complete; rotating any pre-existing live database admin password "
        "remains an operator action."
    ), styles)

    add_sub(story, "7.3 AI Delivery Route Search Benchmark", styles)
    add_body(story, (
        "Evaluating the four search strategies implemented in <i>api/ai-route-search.php</i> on "
        "the representative route from <b>SMCHS (Kitchen Hub)</b> to <b>DHA Phase 6</b> "
        "demonstrates the theoretical and practical superiority of informed heuristic search "
        "(Table 7.3 and Figure 7.1). While BFS finds a 2-hop path of 11.3 km (sub-optimal in "
        "distance) and DFS explores a 20.1 km detour, both UCS and A* discover the optimal "
        "9.4 km route—with A* expanding 44.4% fewer nodes than UCS (5 vs. 9 nodes)."
    ), styles)

    algo_rows = [
        ["Algorithm", "Search Type", "Discovered Route (SMCHS -> DHA Phase 6)", "Distance", "Nodes Expanded"],
        ["BFS", "Uninformed", "SMCHS -> Shahrah-e-Faisal -> DHA Phase 6", "11.3 km", "9"],
        ["DFS", "Uninformed", "SMCHS -> PECHS -> Bahadurabad -> ... -> DHA Phase 6", "20.1 km", "6"],
        ["UCS", "Uninformed (Cost)", "SMCHS -> DHA Phase 5 -> DHA Phase 6", "9.4 km", "9"],
        ["A* Search", "Informed (Heuristic)", "SMCHS -> DHA Phase 5 -> DHA Phase 6", "9.4 km (Optimal)", "5 (Best)"],
    ]
    add_table(story, "Table 7.3: Route Search Algorithm Comparison (SMCHS to DHA Phase 6)", algo_rows,
              [2.2 * cm, 3.0 * cm, 5.7 * cm, 2.2 * cm, 2.2 * cm], styles, anchors, recorded_tbls)

    add_figure(story, build_algo_chart(),
               "Figure 7.1: Comparison of Route Cost (km) and Nodes Expanded Across BFS, DFS, UCS, and A*",
               styles, anchors, recorded_figs)

    add_sub(story, "7.4 Discussion & Current Limitations", styles)
    add_body(story, (
        "The experimental and architectural outcomes confirm that vanilla PHP paired with PDO "
        "and Bootstrap 5.3.3 provides a clean, maintainable foundation for multi-module "
        "hospitality systems. Keeping the ZOVIO AI assistant deterministic eliminated external "
        "API latency and ensured 100% alignment with live MySQL inventory. At the same time, "
        "three honest limitations remain for future production rollout: (1) online payments "
        "currently operate in simulated demo mode awaiting merchant gateway APIs, (2) automated "
        "SMS/email order alerts are optional until SMTP credentials are populated, and (3) "
        "end-to-end automated PHPUnit/Playwright CI suites are not yet bundled."
    ), styles)

    story.append(PageBreak())

    # ══════════════════════════════════════════════════════════════════════════
    # 8. CONCLUSION
    # ══════════════════════════════════════════════════════════════════════════
    add_main_heading(story, "8. Conclusion", styles, anchors, recorded_toc)

    add_body(story, (
        "The ZOVIO Restaurant Ordering, Dine-In &amp; AI Assistant System successfully unifies "
        "digital food ordering, live beverage customization, conflict-free dine-in table "
        "reservations, deterministic AI meal curation, A* delivery route visualization, and "
        "dark-mode administrative operations within a single secure web platform. Verified across "
        "42 PHP files with zero syntax errors and hardened against seven major web security "
        "vulnerabilities, ZOVIO meets all ten objectives established at project inception."
    ), styles)

    add_sub(story, "8.1 Key Learning Outcomes", styles)
    add_bullets(story, [
        "<b>End-to-End Full-Stack Architecture:</b> Mastered integrating frontend state (localStorage carts and theme preferences) with atomic server-side PDO transactions.",
        "<b>Relational Schema &amp; Integrity Modeling:</b> Designed a normalized 13-table MySQL schema utilizing foreign keys, ENUM workflows, and DECIMAL precision.",
        "<b>Evidence-Based Security Engineering:</b> Practical application of centralized auth guards, timing-safe CSRF tokens, IDOR mitigation, and server-side price enforcement.",
        "<b>Applied Search &amp; Rule-Based AI:</b> Implemented heuristic A* pathfinding and deterministic regex/scoring recommendation logic grounded in live database availability.",
    ], styles)

    add_sub(story, "8.2 Future Enhancements Roadmap", styles)
    fut_rows = [
        ["Proposed Enhancement", "Priority", "Expected Impact"],
        ["Live Merchant Payment Gateway (JazzCash / Easypaisa / Stripe APIs)", "High", "Automated real-time settlement replacing manual TID review"],
        ["Automated Email & SMS Dispatch via Configured SMTP / Twilio", "High", "Instant customer notifications for order & booking updates"],
        ["Hybrid LLM Integration with Strict DB-Grounded Tool Calling", "Medium", "Richer conversational nuance while preserving stock accuracy"],
        ["Automated PHPUnit & Browser Regression Test Pipeline", "Medium", "Continuous verification of checkout, reservations, and security rules"],
        ["Multi-Branch Inventory & Kitchen Display System (KDS)", "Low", "Scalability across multiple restaurant locations and kitchen screens"],
    ]
    add_table(story, "Table 8.1: Future Enhancements and Scalability Roadmap", fut_rows,
              [6.8 * cm, 2.2 * cm, 6.3 * cm], styles, anchors, recorded_tbls)

    story.append(Spacer(1, 4))
    story.append(HRule(color=CRIMSON, thickness=1.2))
    story.append(Spacer(1, 4))
    story.append(Paragraph(
        "<i>— End of Final Project Report —</i><br/>ZOVIO Restaurant Ordering, Dine-In &amp; AI Assistant System",
        ParagraphStyle("end", fontName="TNR", fontSize=10.5, leading=14, alignment=TA_CENTER, textColor=MUTED_TEXT)
    ))

    return story, recorded_toc, recorded_figs, recorded_tbls


def compile_pdf(story):
    doc = BaseDocTemplate(
        OUTPUT_PATH,
        pagesize=A4,
        leftMargin=MARGIN_L,
        rightMargin=MARGIN_R,
        topMargin=MARGIN_T + 8,
        bottomMargin=MARGIN_B + 8,
        title="ZOVIO Restaurant System — Final Project Report",
        author="ZOVIO Project Team",
        subject="Final Academic Project Report",
    )
    frame_title = Frame(MARGIN_L, MARGIN_B, CONTENT_W, PAGE_H - MARGIN_T - MARGIN_B, id="title_frame",
                        leftPadding=0, rightPadding=0, topPadding=0, bottomPadding=0)
    frame_body = Frame(MARGIN_L, MARGIN_B + 8, CONTENT_W, PAGE_H - MARGIN_T - MARGIN_B - 16, id="body_frame",
                       leftPadding=0, rightPadding=0, topPadding=0, bottomPadding=0)
    doc.addPageTemplates([
        PageTemplate(id="Title", frames=[frame_title], onPage=draw_title_chrome),
        PageTemplate(id="Body", frames=[frame_body], onPage=draw_body_chrome),
    ])
    # Switch to Body template right after PageBreak on Title Page
    from reportlab.platypus import NextPageTemplate
    story.insert(1, NextPageTemplate("Body"))
    doc.build(story)


def main():
    anchors = {}
    # Pass 1: Discover exact page numbers for TOC, List of Figures, List of Tables
    story1, toc_list, fig_list, tbl_list = build_story(anchors=anchors)
    compile_pdf(story1)

    # Pass 2: Render final PDF with exact page numbers populated
    anchors2 = dict(anchors)
    story2, _, _, _ = build_story(anchors=anchors2, toc_list=toc_list, fig_list=fig_list, tbl_list=tbl_list)
    compile_pdf(story2)
    print(f"[OK] Generated {OUTPUT_PATH} ({os.path.getsize(OUTPUT_PATH)} bytes)")


if __name__ == "__main__":
    main()
