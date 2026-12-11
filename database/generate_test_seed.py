#!/usr/bin/env python3
"""
Deterministic generator for `russels_db_test_seed.sql`.
Creates an isolated test database `russels_db_test` with 10,000+ realistic
records for Russel's Glass, Wood and Metals (Digos City, Davao del Sur)
without modifying `russels_db`.
"""

from __future__ import annotations

import datetime as dt
import os
import random
from pathlib import Path

RNG = random.Random(42)

OUTPUT_PATH = Path(__file__).resolve().parent / "russels_db_test_seed.sql"

# Record volume targets (total > 25,000 records)
NUM_CUSTOMERS = 1000
NUM_INQUIRIES = 1500
NUM_STOCK_INS = 200
NUM_QUOTATIONS = 1500
NUM_ORDERS = 1500
NUM_ACTIVITY_LOGS = 2000

BCRYPT_DEMO_HASH = "$2y$10$eO1v04Z6rYpP9e5nK9p5aO5yN0E5Y6uG8e9X0l.3p5e7G8j9H0K1."


def sql_str(val: str | None) -> str:
    if val is None:
        return "NULL"
    escaped = (
        val.replace("\\", "\\\\")
        .replace("'", "\\'")
        .replace("\n", "\\n")
        .replace("\r", "")
    )
    return f"'{escaped}'"


def write_batched_inserts(
    f,
    table: str,
    columns: list[str],
    rows: list[tuple],
    batch_size: int = 500,
) -> None:
    if not rows:
        return
    cols_sql = ", ".join(f"`{c}`" for c in columns)
    for start in range(0, len(rows), batch_size):
        chunk = rows[start : start + batch_size]
        f.write(f"INSERT INTO `{table}` ({cols_sql}) VALUES\n")
        lines = []
        for row in chunk:
            formatted = ", ".join(row)
            lines.append(f"({formatted})")
        f.write(",\n".join(lines))
        f.write(";\n\n")


def rand_date(start: dt.date, end: dt.date) -> dt.date:
    delta = (end - start).days
    return start + dt.timedelta(days=RNG.randint(0, max(0, delta)))


def main() -> None:
    start_date = dt.date(2024, 1, 1)
    end_date = dt.date(2026, 11, 20)

    first_names = [
        "Roberto", "Maria", "Arnel", "Carmela", "Michael", "Ferdinand", "Elena",
        "Victoriano", "Juan", "Pedro", "Jose", "Antonio", "Marisol", "Grace",
        "Danilo", "Ramon", "Teresita", "Lourdes", "Eduardo", "Renato", "Clarissa",
        "Jovito", "Nelia", "Alfonso", "Rowena", "Dennis", "Liza", "Kenji", "Mark",
        "Angelo", "Christine", "Jerome", "kathrina", "Noel", "Evelyn", "Rolando",
    ]
    last_names = [
        "Tan", "Duterte", "Santos", "Sunga", "Yap", "Cruz", "Morales", "Ramos",
        "Dela Cruz", "Penduko", "Alcantara", "Gomez", "Yu", "Uy", "Bautista",
        "Mendoza", "Reyes", "Garcia", "Villanueva", "Fernandez", "Castillo",
        "Aquino", "Torres", "Navarro", "Salazar", "Pascual", "Soriano", "Castro",
    ]
    prefixes = ["", "", "", "", "Engr. ", "Arch. ", "Atty. ", "Dr. ", "Dra. ", "Capt. "]
    barangays = [
        "Brgy. Zone 1", "Brgy. Zone 2", "Brgy. Zone 3", "Brgy. San Jose",
        "Brgy. Tres de Mayo", "Brgy. Aplaya", "Brgy. Colorado", "Brgy. Sinawilan",
        "Brgy. Dawis", "Brgy. Cogon", "Brgy. Kiagot", "Brgy. Ruparan",
        "Brgy. Dulangan", "Brgy. Matti", "Brgy. San Miguel",
    ]
    streets = [
        "Roxas Extension", "Rizal Avenue", "Quezon Avenue", "Estrada 1st",
        "Magsaysay Street", "National Highway", "Purok 5", "Purok Mangga",
        "San Agustin Village", "Sunrise Homes Subd.", "Lapu-Lapu Street",
        "Bonifacio Street", "Luna Street", "mabini Street",
    ]
    business_suffixes = [
        "Builders & Dev Corp", "Architecture & Interior Studio", "Hardware & Supply",
        "Medical Clinic", "Bakery & Cafe", "Trading Corp", "Enterprises",
        "Apartelle & Suites", "Dental Care Center", "Auto Parts & Service",
        "Agri-Ventures", "Commercial Complex", "Construction Services",
    ]

    product_catalog = [
        ("Sliding Glass Door", "4-Panel Sliding Patio Door", '1/4" Bronze Glass, Analok Aluminum Frame 798, Heavy Rollers', (96, 144), (80, 96), (22000, 38000)),
        ("Sliding Glass Window", "2-Panel Aluminum Sliding Window", '3/16" Clear Glass, Analok Aluminum Frame, Crescent Lock', (48, 72), (36, 60), (4500, 9500)),
        ("Metal Window Grills", "Modern Horizontal Security Grills", '1"x1" tubular frame, 12mm solid square bars, epoxy primer finish', (36, 60), (48, 60), (3500, 6800)),
        ("Metal Gate Panel", "Pedestrian & Driveway Steel Gate", '1"x2" rectangular tubular frame, 12mm square bars, deadbolt lock', (36, 144), (72, 84), (11000, 42000)),
        ("Glass Counter Partition", "Commercial Tempered Glass Barrier", '1/2" Tempered clear glass with stainless steel standoff clamps', (60, 120), (30, 42), (14000, 26000)),
        ("Stair Railing", "Stainless 304 Railing with Glass Clamps", '1.5" Stainless tube top rail, 1/4" tempered glass insert', (96, 180), (34, 38), (24000, 48000)),
        ("Vanity Mirrors", "Beveled Polished Vanity Mirror", '1/4" Polished beveled edge mirror with marine ply backing', (24, 48), (36, 60), (3800, 8500)),
        ("Kitchen Modular Cabinet", "L-Shaped Hanging & Base Cabinets", '3/4" Marine plywood body, soft-close hinges, stainless pull handles', (96, 160), (30, 36), (28000, 55000)),
        ("Clinic Glass Partition", "Fixed Glass Partition with Pass-Through", '1/4" Clear glass, white powder-coated aluminum frame', (60, 120), (80, 96), (14000, 29000)),
        ("Display Showcase Counter", "Commercial Glass Display Showcase", '1/4" Clear float glass, mirror backing, aluminum frame', (48, 96), (36, 42), (12000, 24000)),
        ("Solid Wood Door", "Custom Narra/Mahogany Panel Door", 'Solid Narra/Mahogany Door Plank 2x8, polyurethane finish', (32, 38), (80, 84), (15000, 28000)),
        ("Storefront Glass Door", "Frameless Tempered Swing Glass Door", '1/2" Tempered safety glass, patch fittings, floor closer', (36, 72), (84, 96), (22000, 46000)),
    ]

    # 1. Roles
    roles_rows = [
        ("1", sql_str("Owner/Manager"), sql_str("Full administrative authority, reports, settings and user management")),
        ("2", sql_str("Sales/Office Staff"), sql_str("Customer management, inquiries, quotations, orders, payments and scheduling")),
        ("3", sql_str("Fabrication/Installation Staff"), sql_str("View assigned jobs, update fabrication status, record materials consumed")),
    ]

    # 2. Users (keep IDs 1-4 identical to russels_db.sql + 8 additional staff)
    users_data = [
        (1, 1, "Russel V. Alcantara", "admin", "owner@russelsfabrication.com", "0917-111-2222", "Active"),
        (2, 2, "Maria Clara Santos", "sales", "sales@russelsfabrication.com", "0918-333-4444", "Active"),
        (3, 3, "Pedro Penduko", "fabricator", "pedro@russelsfabrication.com", "0920-555-6666", "Active"),
        (4, 3, "Juan Dela Cruz", "installer", "juan@russelsfabrication.com", "0922-777-8888", "Active"),
        (5, 2, "Clarissa Mendoza", "sales2", "clarissa@russelsfabrication.com", "0917-222-3344", "Active"),
        (6, 2, "Angelo Reyes", "sales3", "angelo@russelsfabrication.com", "0918-444-5566", "Active"),
        (7, 3, "Danilo Bautista", "fabricator2", "danilo@russelsfabrication.com", "0919-666-7788", "Active"),
        (8, 3, "Rolando Garcia", "fabricator3", "rolando@russelsfabrication.com", "0920-888-9900", "Active"),
        (9, 3, "Jerome Villanueva", "installer2", "jerome@russelsfabrication.com", "0921-123-4567", "Active"),
        (10, 3, "Noel Fernandez", "installer3", "noel@russelsfabrication.com", "0922-234-5678", "Active"),
        (11, 3, "Mark Torres", "fabricator4", "mark@russelsfabrication.com", "0923-345-6789", "Active"),
        (12, 2, "Nelia Castillo", "sales_intern", "nelia@russelsfabrication.com", "0924-456-7890", "Inactive"),
    ]
    users_rows = [
        (
            str(uid), str(rid), sql_str(fn), sql_str(un), sql_str(BCRYPT_DEMO_HASH),
            sql_str(em), sql_str(ph), sql_str(st)
        )
        for uid, rid, fn, un, em, ph, st in users_data
    ]
    sales_ids = [1, 2, 5, 6]
    staff_ids = [3, 4, 7, 8, 9, 10, 11]

    # 3. Material Categories
    cat_rows = [
        ("1", sql_str("Glass"), sql_str("Flat sheet glass, bronze, reflective, tempered and decorative mirror glass")),
        ("2", sql_str("Wood"), sql_str("Lumber, marine plywood, solid hardwood, molding and composite wood boards")),
        ("3", sql_str("Metal"), sql_str("Aluminum extrusions, tubular steel, angle bars, stainless steel tubes and flats")),
        ("4", sql_str("Hardware"), sql_str("Hinges, rollers, door locks, handles, expansion bolts, screws and rivets")),
        ("5", sql_str("Finishing"), sql_str("Wood stains, polyurethane, lacquers, automotive metal paints, glass sealant silicone")),
    ]

    # 4. Suppliers (20)
    base_suppliers = [
        ("Davao Central Glass Supply Inc.", "Dennis Tan", "0917-234-5678", "sales@davaoglass.com", "Km. 7, Bangkal, Davao City", "Glass, Hardware"),
        ("Digos Southern Lumber & Hardware", "Alfonso Yu", "082-553-2411", "southernlumber@digos.ph", "Rizal Avenue, Digos City, Davao del Sur", "Wood, Hardware"),
        ("Mindanao Steel & Metal Depot", "Rowena Gomez", "0919-456-7890", "orders@mindanaosteel.ph", "McArthur Highway, Digos City", "Metal, Hardware"),
        ("AluTech Systems & Extrusions", "Kenji Uy", "0922-876-5432", "kenji@alutech.com.ph", "Lanang, Davao City", "Metal, Hardware"),
        ("Pacific Pioneer Paints & Sealants", "Liza Morales", "0915-321-6549", "pacificpioneer@gmail.com", "Estrada St., Digos City", "Finishing, Hardware"),
    ]
    suppliers_rows = []
    for i in range(1, 21):
        if i <= 5:
            sn, cp, cn, em, addr, cats = base_suppliers[i - 1]
        else:
            city = RNG.choice(["Digos City", "Davao City", "Bansalan, Davao del Sur", "Santa Cruz, Davao del Sur"])
            cat = RNG.choice(["Glass, Hardware", "Wood, Hardware", "Metal, Hardware", "Finishing, Hardware", "Metal, Glass"])
            sn = f"{RNG.choice(['Southern', 'Mindanao', 'Davao', 'Apo', 'Padada', 'Metro'])} {RNG.choice(['Glass', 'Timber', 'Steel', 'Builders', 'Industrial'])} Supply #{i}"
            cp = f"{RNG.choice(first_names).title()} {RNG.choice(last_names)}"
            cn = f"09{RNG.randint(15, 29)}-{RNG.randint(100, 999)}-{RNG.randint(1000, 9999)}"
            em = f"supplier{i}@mindanaosupply.ph"
            addr = f"{RNG.choice(streets)}, {city}"
            cats = cat
        status = "Active" if i <= 18 else "Inactive"
        suppliers_rows.append((str(i), sql_str(sn), sql_str(cp), sql_str(cn), sql_str(em), sql_str(addr), sql_str(cats), sql_str(status)))

    # 5. Materials (80 items)
    base_materials = [
        (1, 1, "MAT-GLS-001", '1/4" Clear Float Glass', "sq.ft", 85.00, 130.00, 350.00, 50.00),
        (1, 1, "MAT-GLS-002", '1/4" Bronze Glass', "sq.ft", 110.00, 165.00, 180.00, 40.00),
        (1, 1, "MAT-GLS-003", '1/4" Dark Bronze Reflective Glass', "sq.ft", 145.00, 210.00, 120.00, 30.00),
        (1, 1, "MAT-GLS-004", '3/16" Clear Glass', "sq.ft", 65.00, 95.00, 240.00, 50.00),
        (1, 1, "MAT-GLS-005", '1/4" Polished Edge Mirror Sheet', "sq.ft", 125.00, 185.00, 95.00, 25.00),
        (1, 1, "MAT-GLS-006", '1/2" Tempered Safety Glass', "sq.ft", 260.00, 380.00, 15.00, 20.00),
        (2, 2, "MAT-WOD-001", '3/4" Marine Plywood (4x8 ft)', "sheets", 1250.00, 1650.00, 45.00, 15.00),
        (2, 2, "MAT-WOD-002", '1/2" Marine Plywood (4x8 ft)', "sheets", 880.00, 1180.00, 38.00, 15.00),
        (2, 2, "MAT-WOD-003", '2" x 2" x 12 ft Good Lumber', "pcs", 185.00, 260.00, 75.00, 25.00),
        (2, 2, "MAT-WOD-004", '2" x 4" x 12 ft Good Lumber', "pcs", 360.00, 490.00, 52.00, 20.00),
        (2, 2, "MAT-WOD-005", "Solid Narra/Mahogany Door Plank 2x8", "linear ft", 140.00, 220.00, 8.00, 15.00),
        (3, 3, "MAT-MTL-001", '1" x 1" x 1.5mm Square Tubular Steel', "pcs", 320.00, 450.00, 85.00, 20.00),
        (3, 3, "MAT-MTL-002", '1" x 2" x 1.5mm Rectangular Tubular Steel', "pcs", 460.00, 640.00, 60.00, 20.00),
        (3, 3, "MAT-MTL-003", "12mm Solid Square Plain Bar", "pcs", 280.00, 390.00, 90.00, 25.00),
        (3, 3, "MAT-MTL-004", '1.5" Stainless Steel Tube (304 grade)', "pcs", 1150.00, 1550.00, 12.00, 15.00),
        (3, 4, "MAT-MTL-005", "Aluminum Sliding Frame Section 798 (Analok)", "pcs", 680.00, 920.00, 42.00, 15.00),
        (3, 4, "MAT-MTL-006", "Aluminum Tubular 1x4 (Powder Coated White)", "pcs", 890.00, 1200.00, 28.00, 10.00),
        (4, 1, "MAT-HDW-001", "Heavy Duty Sliding Glass Door Roller Set", "set", 145.00, 220.00, 65.00, 15.00),
        (4, 1, "MAT-HDW-002", "Crescent Window Lock (Analok)", "pcs", 85.00, 130.00, 80.00, 20.00),
        (4, 2, "MAT-HDW-003", "Soft-Close Concealed Cabinet Hinges", "pair", 75.00, 120.00, 110.00, 30.00),
        (4, 2, "MAT-HDW-004", "Stainless Cabinet Pull Handle 128mm", "pcs", 55.00, 90.00, 95.00, 25.00),
        (4, 3, "MAT-HDW-005", 'Dynabolt Expansion Anchors 3/8 x 3"', "pcs", 14.00, 25.00, 300.00, 50.00),
        (5, 5, "MAT-FIN-001", "Clear Neutral Silicone Sealant (Cartridge)", "tube", 135.00, 195.00, 85.00, 20.00),
        (5, 5, "MAT-FIN-002", "Black Weatherproof Silicone Sealant", "tube", 145.00, 210.00, 60.00, 15.00),
        (5, 5, "MAT-FIN-003", "Epoxy Primer Gray with Catalyst", "gallon", 780.00, 1050.00, 6.00, 10.00),
    ]
    cat_prefixes = {1: "GLS", 2: "WOD", 3: "MTL", 4: "HDW", 5: "FIN"}
    cat_units = {1: "sq.ft", 2: "sheets", 3: "pcs", 4: "pcs", 5: "liter"}
    cat_counts = {1: 6, 2: 5, 3: 6, 4: 5, 5: 3}
    materials_rows = []
    material_costs = {}
    material_qty = {}

    for idx, (cid, sid, code, name, unit, cost, price, qoh, rol) in enumerate(base_materials, start=1):
        materials_rows.append((
            str(idx), str(cid), str(sid), sql_str(code), sql_str(name), sql_str(unit),
            f"{cost:.2f}", f"{price:.2f}", f"{qoh:.2f}", f"{rol:.2f}"
        ))
        material_costs[idx] = cost
        material_qty[idx] = qoh

    for idx in range(26, 81):
        cid = ((idx - 26) % 5) + 1
        cat_counts[cid] += 1
        code = f"MAT-{cat_prefixes[cid]}-{cat_counts[cid]:03d}"
        sid = RNG.randint(1, 18)
        unit = cat_units[cid]
        cost = round(RNG.uniform(45.0, 1800.0), 2)
        price = round(cost * RNG.uniform(1.30, 1.55), 2)
        rol = float(RNG.choice([10, 15, 20, 25, 30]))
        qoh = float(RNG.randint(5, 250))
        name = f"Shop {['Glass', 'Wood', 'Metal', 'Hardware', 'Finishing'][cid - 1]} Spec Item #{cat_counts[cid]:03d}"
        materials_rows.append((
            str(idx), str(cid), str(sid), sql_str(code), sql_str(name), sql_str(unit),
            f"{cost:.2f}", f"{price:.2f}", f"{qoh:.2f}", f"{rol:.2f}"
        ))
        material_costs[idx] = cost
        material_qty[idx] = qoh

    # 6. Customers (1,000)
    customers_rows = []
    customer_addresses = {}
    for cid in range(1, NUM_CUSTOMERS + 1):
        ctype = RNG.choices(["Homeowner", "Contractor", "Business"], weights=[55, 25, 20])[0]
        fn = RNG.choice(first_names).title()
        ln = RNG.choice(last_names)
        prefix = RNG.choice(prefixes) if ctype != "Business" else ""
        if ctype == "Business":
            comp = f"{ln} {RNG.choice(business_suffixes)}"
            name = f"{comp} - {fn} {ln}"
        elif ctype == "Contractor":
            comp = f"{ln} {RNG.choice(['Builders', 'Construction', 'Metal & Glass Works', 'Design Studio'])}"
            name = f"{prefix}{fn} {ln}".strip()
        else:
            comp = None
            name = f"{prefix}{fn} {ln}".strip()
        phone = f"09{RNG.randint(15, 29)}-{RNG.randint(100, 999)}-{RNG.randint(1000, 9999)}"
        email = f"{fn.lower()}.{ln.lower().replace(' ', '')}{cid}@example.ph"
        addr = f"{RNG.choice(streets)}, {RNG.choice(barangays)}, Digos City"
        customer_addresses[cid] = addr
        customers_rows.append((
            str(cid), sql_str(ctype), sql_str(name), sql_str(comp),
            sql_str(phone), sql_str(email), sql_str(addr)
        ))

    # 7. Inquiries (1,500)
    inquiries_rows = []
    inquiry_statuses = ["New", "Quoted", "Declined", "Closed"]
    for iid in range(1, NUM_INQUIRIES + 1):
        cust_id = RNG.randint(1, NUM_CUSTOMERS)
        idate = rand_date(start_date, end_date)
        prod = RNG.choice(product_catalog)
        inq_no = f"INQ-{idate.year}-{iid:05d}"
        notes = f"Client requested {prod[0]} ({prod[1]}), approx {RNG.randint(*prod[3])}x{RNG.randint(*prod[4])} in. Site: {customer_addresses[cust_id]}."
        st = RNG.choices(inquiry_statuses, weights=[15, 65, 10, 10])[0]
        handler = RNG.choice(sales_ids)
        inquiries_rows.append((
            str(iid), sql_str(inq_no), str(cust_id), sql_str(idate.isoformat()),
            sql_str(prod[0]), sql_str(notes), sql_str(st), str(handler)
        ))

    # 8. Stock-ins (200) & Stock-in items (~600) & Stock Movements
    stock_ins_rows = []
    stock_in_items_rows = []
    stock_movements_rows = []
    sii_id = 1
    sm_id = 1
    for sid_in in range(1, NUM_STOCK_INS + 1):
        sup_id = RNG.randint(1, 18)
        ddate = rand_date(start_date, end_date)
        ref_no = f"STK-{ddate.year}-{sid_in:05d}"
        rec_by = RNG.choice([1, 2, 3, 5])
        num_items = RNG.randint(2, 4)
        total_cost = 0.0
        chosen_mats = RNG.sample(range(1, 81), num_items)
        for mat_id in chosen_mats:
            qty = float(RNG.randint(10, 100))
            ucost = material_costs[mat_id]
            sub = round(qty * ucost, 2)
            total_cost += sub
            stock_in_items_rows.append((
                str(sii_id), str(sid_in), str(mat_id),
                f"{qty:.2f}", f"{ucost:.2f}", f"{sub:.2f}"
            ))
            material_qty[mat_id] += qty
            stock_movements_rows.append((
                str(sm_id), str(mat_id), sql_str("Stock In"), f"{qty:.2f}",
                f"{material_qty[mat_id]:.2f}", sql_str("Supplier Delivery"), str(sid_in),
                sql_str(f"Supplier delivery {ref_no}"), str(rec_by),
                sql_str(f"{ddate.isoformat()} {RNG.randint(8,16):02d}:{RNG.randint(0,59):02d}:00")
            ))
            sm_id += 1
            sii_id += 1
        stock_ins_rows.append((
            str(sid_in), sql_str(ref_no), str(sup_id), sql_str(ddate.isoformat()),
            f"{total_cost:.2f}", sql_str(f"Batch delivery {ref_no}"), str(rec_by)
        ))

    # 9. Quotations (1,500) & Quotation Items (3,000)
    quotations_rows = []
    quotation_items_rows = []
    qi_id = 1
    approved_quotations = []
    for qid in range(1, NUM_QUOTATIONS + 1):
        cust_id = RNG.randint(1, NUM_CUSTOMERS)
        inq_id = qid if qid <= NUM_INQUIRIES and RNG.random() < 0.7 else None
        d_issued = rand_date(start_date, end_date)
        v_until = d_issued + dt.timedelta(days=30)
        q_no = f"QT-{d_issued.year}-{qid:05d}"
        num_items = RNG.randint(1, 3)
        sub_total = 0.0
        for _ in range(num_items):
            prod = RNG.choice(product_catalog)
            w = float(RNG.randint(*prod[3]))
            h = float(RNG.randint(*prod[4]))
            qty = RNG.randint(1, 4)
            uprice = float(RNG.randint(*prod[5]))
            item_sub = round(qty * uprice, 2)
            sub_total += item_sub
            quotation_items_rows.append((
                str(qi_id), str(qid), sql_str(prod[0]), sql_str(prod[1]),
                f"{w:.2f}", f"{h:.2f}", sql_str("inches"), str(qty),
                sql_str(prod[2]), f"{uprice:.2f}", f"{item_sub:.2f}"
            ))
            qi_id += 1
        disc = float(RNG.choice([0, 0, 500, 1000, 1500, 2000]))
        if disc > sub_total * 0.2:
            disc = 0.0
        total_amt = round(sub_total - disc, 2)
        q_status = RNG.choices(["Draft", "Sent", "Approved", "Rejected", "Expired"], weights=[10, 20, 55, 8, 7])[0]
        if q_status == "Approved":
            approved_quotations.append((qid, cust_id, d_issued, total_amt))
        creator = RNG.choice(sales_ids)
        quotations_rows.append((
            str(qid), sql_str(q_no), str(cust_id), str(inq_id) if inq_id else "NULL",
            sql_str(d_issued.isoformat()), sql_str(v_until.isoformat()),
            f"{sub_total:.2f}", f"{disc:.2f}", f"{total_amt:.2f}", sql_str(q_status),
            sql_str("50% down payment required before fabrication. Balance upon installation."),
            str(creator)
        ))

    # 10. Orders (1,500), Order Items, Order Required Materials, Job Orders, Job Materials Used, Payments
    orders_rows = []
    order_items_rows = []
    orm_rows = []
    job_orders_rows = []
    jmu_rows = []
    payments_rows = []

    oi_id = 1
    orm_id = 1
    jmu_id = 1
    pay_id = 1

    for oid in range(1, NUM_ORDERS + 1):
        if oid <= len(approved_quotations) and RNG.random() < 0.75:
            qid, cust_id, q_date, _ = approved_quotations[oid - 1]
            odate = q_date + dt.timedelta(days=RNG.randint(1, 5))
        else:
            qid = None
            cust_id = RNG.randint(1, NUM_CUSTOMERS)
            odate = rand_date(start_date, end_date)

        target_date = odate + dt.timedelta(days=RNG.randint(7, 21))
        ord_no = f"ORD-{odate.year}-{oid:05d}"

        num_items = RNG.randint(1, 3)
        total_amt = 0.0
        for _ in range(num_items):
            prod = RNG.choice(product_catalog)
            w = float(RNG.randint(*prod[3]))
            h = float(RNG.randint(*prod[4]))
            qty = RNG.randint(1, 3)
            uprice = float(RNG.randint(*prod[5]))
            sub = round(qty * uprice, 2)
            total_amt += sub
            order_items_rows.append((
                str(oi_id), str(oid), sql_str(prod[0]), sql_str(prod[1]),
                f"{w:.2f}", f"{h:.2f}", sql_str("inches"), str(qty),
                sql_str(prod[2]), f"{uprice:.2f}", f"{sub:.2f}"
            ))
            oi_id += 1

        # BOM (2 materials per order)
        bom_mats = RNG.sample(range(1, 26), 2)
        for mat_id in bom_mats:
            est_qty = float(RNG.randint(2, 40))
            orm_rows.append((
                str(orm_id), str(oid), str(mat_id), f"{est_qty:.2f}",
                sql_str("Estimated BOM requirement")
            ))
            orm_id += 1

        # Order status & payment consistency
        o_status = RNG.choices(["Pending", "In Progress", "Ready", "Completed", "Cancelled"], weights=[10, 20, 15, 50, 5])[0]
        if o_status == "Completed":
            p_status = RNG.choices(["Paid", "Partial"], weights=[90, 10])[0]
        elif o_status == "Cancelled":
            p_status = "Unpaid"
        else:
            p_status = RNG.choices(["Unpaid", "Partial", "Paid"], weights=[25, 55, 20])[0]

        if p_status == "Unpaid":
            amt_paid = 0.00
        elif p_status == "Paid":
            amt_paid = total_amt
        else:
            amt_paid = round(total_amt * RNG.choice([0.4, 0.5, 0.6]), 2)
        balance = round(total_amt - amt_paid, 2)

        creator = RNG.choice(sales_ids)
        orders_rows.append((
            str(oid), sql_str(ord_no), str(cust_id), str(qid) if qid else "NULL",
            sql_str(odate.isoformat()), sql_str(target_date.isoformat()),
            f"{total_amt:.2f}", f"{amt_paid:.2f}", f"{balance:.2f}",
            sql_str(o_status), sql_str(p_status),
            sql_str(f"Order {ord_no} scheduled for {customer_addresses[cust_id]}"),
            str(creator)
        ))

        # Payments matching amt_paid
        if amt_paid > 0:
            if p_status == "Paid" and RNG.random() < 0.7:
                # 2 payments: Down Payment + Balance Clearance
                dp = round(amt_paid * 0.5, 2)
                bal_clr = round(amt_paid - dp, 2)
                for p_idx, (p_amt, p_type, p_offset) in enumerate([
                    (dp, "Down Payment", 0),
                    (bal_clr, "Balance Clearance", RNG.randint(5, 14)),
                ]):
                    pdate = odate + dt.timedelta(days=p_offset)
                    pmeth = RNG.choice(["Cash", "GCash", "Bank Transfer", "Check"])
                    ref = f"{pmeth[:2].upper()}-{RNG.randint(10000000, 99999999)}" if pmeth != "Cash" else None
                    payments_rows.append((
                        str(pay_id), sql_str(f"OR-{pdate.year}-{pay_id:05d}"), str(oid),
                        sql_str(pdate.isoformat()), f"{p_amt:.2f}", sql_str(pmeth),
                        sql_str(ref), sql_str(p_type), str(creator),
                        sql_str(f"{p_type} for {ord_no}")
                    ))
                    pay_id += 1
            else:
                p_type = "Full Payment" if p_status == "Paid" else "Down Payment"
                pmeth = RNG.choice(["Cash", "GCash", "Bank Transfer", "Check"])
                ref = f"{pmeth[:2].upper()}-{RNG.randint(10000000, 99999999)}" if pmeth != "Cash" else None
                payments_rows.append((
                    str(pay_id), sql_str(f"OR-{odate.year}-{pay_id:05d}"), str(oid),
                    sql_str(odate.isoformat()), f"{amt_paid:.2f}", sql_str(pmeth),
                    sql_str(ref), sql_str(p_type), str(creator),
                    sql_str(f"{p_type} for {ord_no}")
                ))
                pay_id += 1

        # Job Order (1 per order)
        job_no = f"JOB-{odate.year}-{oid:05d}"
        fab_start = odate + dt.timedelta(days=1)
        fab_end = fab_start + dt.timedelta(days=RNG.randint(3, 10))
        inst_date = fab_end + dt.timedelta(days=RNG.randint(1, 3))
        if o_status == "Completed":
            j_status = "Completed"
            comp_dt = f"{inst_date.isoformat()} {RNG.randint(9, 17):02d}:{RNG.randint(0, 59):02d}:00"
        elif o_status == "Cancelled":
            j_status = "Cancelled"
            comp_dt = None
        elif o_status == "Ready":
            j_status = "Ready for Install/Delivery"
            comp_dt = None
        elif o_status == "In Progress":
            j_status = RNG.choice(["Materials Ready", "In Fabrication", "Finishing"])
            comp_dt = None
        else:
            j_status = "Pending"
            comp_dt = None

        assigned = RNG.choice(staff_ids)
        svc = RNG.choices(["Installation", "Delivery", "Shop Pickup"], weights=[70, 20, 10])[0]
        job_orders_rows.append((
            str(oid), sql_str(job_no), str(oid), str(assigned), sql_str(svc),
            sql_str(fab_start.isoformat()), sql_str(fab_end.isoformat()),
            sql_str(inst_date.isoformat()), sql_str(j_status),
            sql_str(customer_addresses[cust_id]), sql_str(comp_dt),
            sql_str("Verify site measurements before final installation."),
            str(creator)
        ))

        # Job materials used (2 rows per job)
        is_ded = 1 if j_status == "Completed" else 0
        for mat_id in bom_mats:
            used_qty = float(RNG.randint(2, 25))
            rec_dt = f"{fab_start.isoformat()} {RNG.randint(8, 17):02d}:{RNG.randint(0, 59):02d}:00"
            jmu_rows.append((
                str(jmu_id), str(oid), str(mat_id), f"{used_qty:.2f}",
                sql_str(rec_dt), str(assigned), str(is_ded),
                sql_str("Shop floor material consumption")
            ))
            jmu_id += 1
            if is_ded:
                material_qty[mat_id] = max(0.0, material_qty[mat_id] - used_qty)
                stock_movements_rows.append((
                    str(sm_id), str(mat_id), sql_str("Stock Out"), f"{used_qty:.2f}",
                    f"{material_qty[mat_id]:.2f}", sql_str("Job Order Consumption"), str(oid),
                    sql_str(f"Consumed for {job_no}"), str(assigned), sql_str(rec_dt)
                ))
                sm_id += 1

    # 11. Activity Logs (2,000)
    actions = [
        ("LOGIN", "User logged into system"),
        ("CREATE_INQUIRY", "Logged new customer inquiry"),
        ("CREATE_QUOTATION", "Generated measurement quotation"),
        ("CREATE_ORDER", "Converted quotation to confirmed order"),
        ("RECORD_PAYMENT", "Recorded official receipt payment"),
        ("JOB_STATUS_CHANGE", "Updated job order fabrication status"),
        ("STOCK_IN", "Recorded supplier material delivery"),
    ]
    activity_rows = []
    for aid in range(1, NUM_ACTIVITY_LOGS + 1):
        uid = RNG.randint(1, 11)
        act, desc = RNG.choice(actions)
        adate = rand_date(start_date, end_date)
        ts = f"{adate.isoformat()} {RNG.randint(8, 18):02d}:{RNG.randint(0, 59):02d}:{RNG.randint(0, 59):02d}"
        activity_rows.append((
            str(aid), str(uid), sql_str(act), sql_str(f"{desc} (#{aid})"),
            sql_str("127.0.0.1"), sql_str(ts)
        ))

    # Read schema DDL from database/russels_db.sql (lines 8 to 364, fixing line 1 typo)
    schema_src = (Path(__file__).resolve().parent / "russels_db.sql").read_text(encoding="utf-8")
    schema_lines = schema_src.splitlines()
    # Extract DDL from CREATE DATABASE through SET FOREIGN_KEY_CHECKS = 1;
    ddl_lines = []
    in_ddl = False
    for line in schema_lines:
        if line.startswith("CREATE DATABASE IF NOT EXISTS"):
            in_ddl = True
        if in_ddl:
            ddl_lines.append(line.replace("`russels_db`", "`russels_db_test`"))
        if line.strip() == "SET FOREIGN_KEY_CHECKS = 1;":
            break
    ddl_block = "\n".join(ddl_lines)

    with OUTPUT_PATH.open("w", encoding="utf-8", newline="\n") as f:
        f.write("-- =====================================================================\n")
        f.write("-- TEST DATABASE SEED: russels_db_test\n")
        f.write("-- System: Russel's Glass, Wood and Metals (Digos City)\n")
        f.write("-- Purpose: Isolated 10,000+ record stress-test & capstone practice DB\n")
        f.write("-- NOTE: Completely separate from `russels_db`.\n")
        f.write("-- =====================================================================\n\n")
        f.write(ddl_block)
        f.write("\n\nSET FOREIGN_KEY_CHECKS = 0;\n\n")

        write_batched_inserts(f, "roles", ["id", "role_name", "description"], roles_rows)
        write_batched_inserts(f, "users", ["id", "role_id", "fullname", "username", "password", "email", "phone", "status"], users_rows)
        write_batched_inserts(f, "material_categories", ["id", "category_name", "description"], cat_rows)
        write_batched_inserts(f, "suppliers", ["id", "supplier_name", "contact_person", "contact_number", "email", "address", "categories_supplied", "status"], suppliers_rows)
        write_batched_inserts(f, "materials", ["id", "category_id", "supplier_id", "material_code", "material_name", "unit", "unit_cost", "unit_price", "quantity_on_hand", "reorder_level"], materials_rows)
        write_batched_inserts(f, "customers", ["id", "customer_type", "name", "company_name", "contact_number", "email", "address"], customers_rows)
        write_batched_inserts(f, "inquiries", ["id", "inquiry_number", "customer_id", "inquiry_date", "product_type", "design_notes", "status", "handled_by"], inquiries_rows)
        write_batched_inserts(f, "stock_ins", ["id", "reference_no", "supplier_id", "delivery_date", "total_cost", "remarks", "received_by"], stock_ins_rows)
        write_batched_inserts(f, "stock_in_items", ["id", "stock_in_id", "material_id", "quantity", "unit_cost", "subtotal"], stock_in_items_rows)
        write_batched_inserts(f, "quotations", ["id", "quotation_number", "customer_id", "inquiry_id", "date_issued", "valid_until", "subtotal", "discount_amount", "total_amount", "status", "terms_conditions", "created_by"], quotations_rows)
        write_batched_inserts(f, "quotation_items", ["id", "quotation_id", "product_type", "item_description", "width", "height", "dimension_unit", "quantity", "material_specs", "unit_price", "subtotal"], quotation_items_rows)
        write_batched_inserts(f, "orders", ["id", "order_number", "customer_id", "quotation_id", "order_date", "target_completion_date", "total_amount", "amount_paid", "balance", "order_status", "payment_status", "notes", "created_by"], orders_rows)
        write_batched_inserts(f, "order_items", ["id", "order_id", "product_type", "item_description", "width", "height", "dimension_unit", "quantity", "material_specs", "unit_price", "subtotal"], order_items_rows)
        write_batched_inserts(f, "order_required_materials", ["id", "order_id", "material_id", "estimated_qty", "notes"], orm_rows)
        write_batched_inserts(f, "job_orders", ["id", "job_number", "order_id", "assigned_staff_id", "service_type", "fabrication_start_date", "fabrication_end_date", "installation_delivery_date", "status", "installation_address", "completion_date", "instructions", "created_by"], job_orders_rows)
        write_batched_inserts(f, "job_materials_used", ["id", "job_order_id", "material_id", "quantity_used", "date_recorded", "recorded_by", "is_deducted", "notes"], jmu_rows)
        write_batched_inserts(f, "stock_movements", ["id", "material_id", "movement_type", "quantity", "balance_after", "reference_type", "reference_id", "remarks", "created_by", "created_at"], stock_movements_rows)
        write_batched_inserts(f, "payments", ["id", "payment_number", "order_id", "payment_date", "amount", "payment_method", "reference_number", "payment_type", "received_by", "remarks"], payments_rows)
        write_batched_inserts(f, "activity_logs", ["id", "user_id", "action", "details", "ip_address", "created_at"], activity_rows)

        f.write("SET FOREIGN_KEY_CHECKS = 1;\n")

    counts = {
        "roles": len(roles_rows),
        "users": len(users_rows),
        "material_categories": len(cat_rows),
        "suppliers": len(suppliers_rows),
        "materials": len(materials_rows),
        "customers": len(customers_rows),
        "inquiries": len(inquiries_rows),
        "stock_ins": len(stock_ins_rows),
        "stock_in_items": len(stock_in_items_rows),
        "quotations": len(quotations_rows),
        "quotation_items": len(quotation_items_rows),
        "orders": len(orders_rows),
        "order_items": len(order_items_rows),
        "order_required_materials": len(orm_rows),
        "job_orders": len(job_orders_rows),
        "job_materials_used": len(jmu_rows),
        "stock_movements": len(stock_movements_rows),
        "payments": len(payments_rows),
        "activity_logs": len(activity_rows),
    }
    total = sum(counts.values())
    print(f"Generated {OUTPUT_PATH} ({OUTPUT_PATH.stat().st_size / (1024 * 1024):.2f} MB)")
    for k, v in counts.items():
        print(f"  {k:28s}: {v:,}")
    print(f"  {'TOTAL RECORDS':28s}: {total:,}")


if __name__ == "__main__":
    main()
