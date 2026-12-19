# PRD — Playground Management System

- **Product:** Playground Management & Cashless Membership Platform
- **Document version:** 1.2 (Production Baseline)
- **Date:** 18 December 2026
- **Status:** Approved product & engineering baseline

---

## 1. Executive Summary

Playground is a centralized platform for managing playground operations, member identity, prepaid balances, cashless payments, play-area transactions, cashier shifts, staff, and business reporting.

Members receive an NFC card that identifies their account. The card is not a wallet: member name, status, balance, transaction history, and authorization remain strictly on the server. A staff-operated Android POS terminal reads the card UID, requests the member record from the backend, and processes authorized transactions.

The platform consists of:
- **Owner/Admin Dashboard:** Laravel 13 + Inertia.js + Svelte web application with `shadcn-svelte` UI components.
- **Backend API:** Laravel 13 REST API (`/api/v1`).
- **Database:** PostgreSQL (with UUID v7 primary keys, integer `BIGINT` IDR amounts, `TIMESTAMPTZ` UTC timestamps).
- **POS Application:** Flutter Android app running on a compatible Android POS terminal (initial target: Blueprint mPOS332).
- **Card:** MIFARE Classic 1K / S50, 13.56 MHz, ISO/IEC 14443 Type A, for MVP identity lookup by UID.
- **Peripheral Hardware:** Built-in NFC reader and thermal printer, subject to device API/SDK validation.

The MVP prioritizes reliable member lookup, top-up, cashless play transactions, multi-person card tapping, mandatory cashier shift reconciliation, strict ledger correctness, and owner visibility into revenue.

---

## 2. Product Goals

- Register and manage members centrally with mandatory initial identity (full name & phone number).
- Identify members by tapping an NFC card; support configurable card issuance/replacement fees (free or paid).
- Store all balances and immutable transaction records in PostgreSQL.
- Support consecutive card taps for multiple guests (1 tap = 1 person, 2 taps = 2 people, etc.) safely without double-charging on network retries.
- Enforce mandatory cashier shift opening/closing and physical cash drawer reconciliation.
- Give owners near-real-time visibility into sales, wallet liabilities, card fees, and operations.
- Provide audit trails for all financial, card, shift, and staff actions.
- Support instant blocking and seamless replacement of lost/damaged cards without losing member wallet balance.

### 2.1 Non-goals for MVP

- Native iOS member app.
- Online public member self-service portal.
- Multi-branch franchise consolidation (schema/IDs should not prevent future extension).
- Offline financial transactions (requires emergency manual SOP when internet is down).
- Loyalty points, coupons, complex promotions, and subscriptions.
- Direct payment-gateway integration unless added as a separate scope.

---

## 3. Users and Roles

| Role | Main Permissions |
| :--- | :--- |
| **Owner** | Full business visibility, reports, configuration (card pricing, limits), staff and permissions, shift overrides, ledger reconciliation |
| **Admin** | Member, card, product/wahana, pricing, POS device provisioning, and operational management |
| **Supervisor** | Monitor POS, shifts, transactions, approve refunds/reversals (PIN), and review cash variances |
| **Cashier** | Open/close own shift, register members, issue/replace cards, collect card fees, process top-ups, view permitted member details |
| **Operator** | Identify member via NFC tap and charge approved wahana/play transactions |
| **Auditor** *(optional)* | Read-only access to reports, ledger, shift logs, and audit logs |

Permissions must be enforced by the backend (Laravel Policies / Middleware), never only hidden in the UI.

---

## 4. System Architecture

```text
                 OWNER / ADMIN
                Web Dashboard
      Laravel 13 + Inertia.js + Svelte
               (shadcn-svelte)
                      |
                      | Inertia / HTTPS
                      |
              Laravel 13 Backend
       Auth / Members / Wallet / Shifts
      Transactions / Wahana / Reports / POS
                      |
                  PostgreSQL
         (UUID v7 / Row Locks / Ledger)
                      |
              Redis (optional)
          Cache / Queue / Realtime
                      |
                HTTPS REST API
                      |
              Flutter Android POS
                      |
          +-----------+------------+
          |                        |
     NFC Reader                Thermal Printer
   MIFARE Classic 1K          Receipt printing
```

### 4.1 Technology Stack

| Layer | Technology |
| :--- | :--- |
| **Backend/API** | Laravel 13, PHP |
| **Database** | PostgreSQL (UUID v7 primary keys, `BIGINT` IDR, `TIMESTAMPTZ` UTC) |
| **ORM** | Laravel Eloquent |
| **Web Dashboard** | Laravel 13 + Inertia.js + Svelte 5 (TypeScript, Vite) |
| **CSS/UI Components** | `shadcn-svelte` + Tailwind CSS (all web dashboard UI components) |
| **Authentication** | Laravel session auth (Web/Inertia) & Dual-layer Device Token + Laravel Sanctum user token (POS REST API) |
| **Authorization** | Laravel Policies / Gates + role-permission enforcement |
| **Mobile POS** | Flutter |
| **Flutter State** | Riverpod |
| **Flutter Routing** | GoRouter |
| **HTTP Client** | Dio |
| **NFC** | Android NFC APIs via Kotlin platform channel or verified vendor SDK |
| **Printer** | Verified mPOS332 SDK/API or supported Android printing interface (ESC/POS) |
| **Cache/Queue** | Redis + Laravel Queue (optional for MVP; scheduler required for daily ledger reconciliation) |
| **Realtime** | Laravel Reverb or polling initially |
| **API Documentation** | OpenAPI 3.1 |
| **Deployment** | Linux server, Nginx, PHP-FPM, PostgreSQL, TLS |

**Architecture decision:** Laravel + PostgreSQL is the single source of truth for business rules, timestamps, and financial transactions. Both the Svelte/Inertia web frontend and the Flutter POS app are clients only; neither may calculate or independently persist authoritative balances or timestamps.

---

## 5. Core Product Modules

### 5.1 Authentication, Device Pairing, and Access Control

- Login/logout for owner, admin, supervisor, cashier, and operator.
- Dual-layer POS authentication:
  - **Device layer:** Registered `pos_devices` credential (`X-Device-Token` / `X-Device-Id`) provisioned via Admin approval/pairing code and revocable at any time.
  - **Staff layer:** Personal Sanctum Bearer token per logged-in staff member (multiple staff can log in/out across shifts on the same mPOS332 device).
  - Every API request validates **both** active device status and active staff token.
- Role-based permissions enforced at API & Inertia controllers/policies.
- Session/token revocation and device revocation take effect immediately on next request.
- Record login, logout, failed login, failed PIN, and sensitive actions in `audit_logs`.
- **Supervisor PIN confirmation** (bcrypt/argon2 hashed, rate-limited with lockout) required for refunds, reversals, and manual adjustments.

### 5.2 Member Management

**Mandatory initial registration fields:**
- Member ID (UUID v7 internal + readable member code, e.g., `MBR-YYYYMMDD-XXXX`)
- **Full name** *(required at registration)*
- **Phone number** *(required at registration, normalized E.164 / local `08...` format)*

**Optional fields:**
- Date of birth
- Gender
- Notes

**System fields:**
- Registration date (`TIMESTAMPTZ`)
- Member status: `active`, `suspended`, `blocked`, `archived`
- Created by / updated by

**Member features:**
- Create, view, edit, search (by name, masked/full phone, member code, or card UID), and filter members.
- View current wallet balance, linked cards (active & historical), transaction history, and activity log.
- Suspend or unblock member.
- **Privacy & UU PDP Compliance:** Mask phone numbers on operator POS screens and printed receipts (`0812****890`). Support PII anonymization when archiving a member without breaking historical financial ledger integrity. Audit all member data CSV exports.

### 5.3 NFC Card Management (Configurable Pricing & Replacement)

- **MVP card:** MIFARE Classic 1K / S50, 13.56 MHz.

**Card pricing configuration (Owner Settings):**
- **New card issuance fee:** Configurable in IDR (`0` = Free / Gratis, or custom paid amount e.g. `Rp 15.000`).
- **Lost/damaged card replacement fee:** Configurable in IDR (`0` = Free / Gratis, or custom paid amount).
- Card fees are recorded as dedicated `CARD_ISSUANCE` / `CARD_REPLACEMENT` revenue transactions (counted in cashier shift reconciliation), **never** added to the member's wallet balance and **never** counted as wallet top-up liability.

**Card data model:**
- Card record ID (UUID v7)
- Normalized hexadecimal UID (uppercase, no colons/spaces, e.g., `04A1B2C3D4E5F6`)
- Member ID
- Status: `active`, `blocked`, `lost`, `replaced`, `retired`
- Issued date & issued by
- Blocked/replaced date, reason, and actor

**Rules:**
- Registration requires member name & phone number upfront, linked to an issued card (or member created and card issued in one cashier flow).
- A card is linked to one member at a time; a UID must be unique across the card registry.
- A member may have historical cards, but only `active` cards may transact.
- **Lost/damaged card replacement flow:**
  1. Cashier looks up the existing member (by name/phone/code) and verifies identity.
  2. Cashier marks the lost card as `lost` (or `replaced`) — old UID is **immediately invalidated** and permanently barred from transacting.
  3. Cashier taps a new blank NFC card, collects replacement fee if configured (`> 0` requires an active open shift), and links the new card to the **existing member record**.
  4. Member's existing wallet balance remains **100% preserved** on the server.
- Every card issue, block, and replacement action is written to `audit_logs`.

> **Security limitation:** MIFARE Classic 1K UID-only identification is clonable. For MVP, mitigate with server-enforced **maximum wallet balance cap**, **daily transaction/spend limits**, **velocity anomaly alerts** (same UID tapped across distant terminals within seconds), rapid card blocking, and documented owner risk acceptance. Plan future migration to DESFire EV3 with AES mutual authentication.

### 5.4 Wallet and Immutable Ledger

*(Full engineering design & PostgreSQL schema specified in [FINANCIAL_ARCHITECTURE.md](file:///home/mahyudindev/code/wahana-app/docs/FINANCIAL_ARCHITECTURE.md).)*

**Core invariants:**
- All balances stored and mutated exclusively server-side in PostgreSQL (`BIGINT` IDR, `TIMESTAMPTZ` UTC).
- `wallet_ledger` is strictly **append-only / immutable** (enforced by PostgreSQL trigger blocking `UPDATE`/`DELETE`), with monotonic `sequence_no` per wallet (`UNIQUE (wallet_id, sequence_no)`) and `CHECK (balance_after = balance_before + signed_amount)`.
- Debit operations use `SELECT ... FOR UPDATE` row locking on `wallets` and `CHECK (balance >= 0)`.
- Every financial write requires a client-generated `Idempotency-Key` (UUID) checked atomically in the same PostgreSQL transaction (`request_hash` validation + response replay on network retry).
- Automated daily + on-demand reconciliation job verifies `wallets.balance == SUM(wallet_ledger.signed_amount)` and sequence continuity.

### 5.5 Cashier Shift Management (Mandatory)

Shift management is **mandatory** for counter cash operations (cash top-ups, cash card fees, shift handovers).

**Shift lifecycle:**
1. **Open Shift:** Cashier starts a shift on a registered POS terminal (or cashier desk) and declares `opening_cash` (modal awal kasir). Only one open shift per cashier/terminal at a time.
2. **Active Shift Tracking:** All cash and manual non-cash `TOPUP`, `CARD_ISSUANCE`, `CARD_REPLACEMENT`, and cash adjustments are linked to `shift_id`.
3. **Close Shift (Tutup Kasir):**
   - Cashier counts physical cash in the drawer and enters `actual_cash`.
   - Backend computes `expected_cash = opening_cash + cash_topups + cash_card_fees - cash_payouts` (blind count recommended so cashier counts honestly before seeing expected total, or visible to Supervisor only).
   - Backend records `cash_variance = actual_cash - expected_cash` (over/short), closes shift, prints Shift Summary Receipt, and logs to `audit_logs`.
- **Enforcement:** Cash top-up and paid card issuance/replacement are rejected (`422 SHIFT_REQUIRED`) if the cashier does not have an active `open` shift.

### 5.6 Top-Up

**Top-up methods for MVP:**
- Cash at cashier (requires active open shift).
- Manual non-cash recording (EDC/QRIS static recording if enabled by owner; tracked separately from physical cash drawer in shift summary).

**Flow:**
1. Cashier ensures shift is open, then searches member or taps NFC card.
2. App displays member name, masked phone, card status, and current balance.
3. Cashier selects/enters top-up amount and payment method (cash / manual non-cash).
4. App shows confirmation; generates fresh `Idempotency-Key`.
5. Backend validates shift, cashier permission, balance cap (`max_wallet_balance`), and posts top-up + `wallet_ledger` atomically.
6. App displays updated balance and prints receipt if printer is enabled.

### 5.7 Wahana / Play Area Management

**Wahana fields:**
- Wahana ID (UUID v7), Code, Name, Description, Category
- Price per entry/tap (`BIGINT` IDR) + optional weekend/holiday price override rule
- Duration (optional informational/session label)
- Status: `active` / `inactive`
- Display order

**Features:**
- Create, edit, enable/disable wahana and categories.
- Price changes audited in `audit_logs`.
- Every `transaction_items` record stores a **price snapshot** (`unit_price`) resolved server-side so historical reports remain invariant when prices change later.

### 5.8 Cashless Play Transaction & Multi-Tap Entry

A single NFC card can be used for **multiple people entering together** (e.g., 1 card tapped once for 1 guest, tapped twice consecutively for 2 guests—each tap deducts the wahana price from the server balance).

**Standard Flow (1 tap = 1 entry, consecutive taps supported):**
1. Operator selects the active wahana on the POS (optionally adjusts `quantity` ≥ 1, or keeps default `1` for tap-per-person).
2. Member taps NFC card.
3. Flutter reads UID (with ~1–1.5s hardware RF-field debounce / tag-lift requirement so holding a card still doesn't accidentally fire multiple reads), generates a **new `Idempotency-Key`** for this tap event, and validates member/card via `POST /cards/lookup` (or combined confirm screen).
4. POS displays member name, masked phone, current balance, wahana, and amount.
5. Operator confirms charge (or uses rapid consecutive confirm for 2nd/3rd guest—each confirmation uses its own distinct `Idempotency-Key`).
6. Backend locks `wallets` row (`FOR UPDATE`), verifies active card/member/wahana, checks sufficient balance, records transaction + price snapshot + `wallet_ledger` debit + updated balance atomically.
7. POS displays updated balance clearly and optionally prints receipt.
8. For a second person using the same card, tapping again initiates a fresh action with a **new `Idempotency-Key`**, deducting the balance again cleanly.

**Network Timeout & Retry Guarantee:**
- If the network drops after sending a tap charge, Flutter **never** issues a new `Idempotency-Key` for that unresolved tap; it retries with the **exact same `Idempotency-Key`** or queries `GET /transactions/by-idempotency/{key}` so a slow connection never causes an accidental double charge, while intentional 2nd taps always work.

**Failure cases (with standardized API error codes):**
- `CARD_NOT_FOUND`, `CARD_BLOCKED`, `CARD_LOST`, `CARD_REPLACED`
- `MEMBER_SUSPENDED`, `MEMBER_BLOCKED`
- `INSUFFICIENT_BALANCE`
- `WAHANA_INACTIVE`
- `SHIFT_REQUIRED`
- `DEVICE_UNAUTHORIZED`, `DEVICE_REVOKED`
- `IDEMPOTENCY_CONFLICT`, `REQUEST_IN_PROGRESS`
- `DAILY_LIMIT_EXCEEDED`, `APP_UPDATE_REQUIRED`

> **Important:** Never debit optimistically on the device. The backend response is always authoritative.

### 5.9 Transaction Management, Refunds & Reversals

**Dashboard transaction list:**
- Transaction number (`TRX-YYYYMMDD-XXXXXX`), server timestamp (`Asia/Jakarta`), member, transaction type (`TOPUP`, `PLAY_CHARGE`, `CARD_ISSUANCE`, `CARD_REPLACEMENT`, `REFUND`, `REVERSAL`), wahana/qty, amount, staff, POS device, shift ID, status.
- Server-side search, filters, and audited CSV export.

**Refund / Reversal:**
- Restricted to Supervisor / Owner (with mandatory Supervisor PIN confirmation + reason).
- Must reference original transaction; prevents double-refunding already refunded transactions (`FOR UPDATE` lock on original transaction).
- Creates compensating transaction and `wallet_ledger` credit entry atomically.

### 5.10 Owner Dashboard and Business Monitoring

**Explicit accounting separation (no double-counting):**
- **Top-up volume:** Cash/non-cash added to member wallets (`TOPUP` — increases **Wallet Liability**, NOT Play Revenue).
- **Play revenue:** Completed `PLAY_CHARGE` transactions (reduces Wallet Liability, recognized as **Play Revenue**).
- **Card fee revenue:** `CARD_ISSUANCE` + `CARD_REPLACEMENT` fees (recognized as separate non-wallet revenue).
- **Refunds / Reversals:** Deducted from Net Play Revenue (for play refunds) and returned to member wallet.
- **Outstanding wallet liability:** Aggregate `SUM(wallets.balance)` owed to members.
- **Cash collected & Shift variance:** Physical cash collected from top-ups & card fees reconciled per shift.

**Dashboard KPIs & Charts:**
- Today / This Month Gross & Net Play Revenue, Card Fee Revenue, Top-Up Volume, Refund Total, Outstanding Wallet Liability, Active Members, New Members, Average Transaction Value, Active/Open Shifts & Cash Variance Alerts.
- Charts: Revenue by day/week/month, Top-Up vs Play Revenue comparison, Revenue by Wahana, Hourly traffic heatmap/count, Member growth, Cashier/Shift performance, Anomaly/Refund monitoring.

### 5.11 Staff, POS Device Management & Receipt Printing

- **POS devices:** Provisioning/pairing workflow, device ID, name, model (`Blueprint mPOS332`), status (`pending`, `active`, `disabled`, `revoked`), `last_seen_at`, `app_version`, credential revocation.
- **Receipt printing:** Playground header/logo, transaction number, server timestamp (`WIB`), member name + masked phone, transaction type, item/wahana & qty, card fee (if any), amount, balance before & after, staff name, shift code, footer. Print failure never reverses a committed financial transaction; audited receipt reprint supported.

---

## 6. Flutter POS Application

### 6.1 Main Screens & UX

- Login & Device Pairing / Activation
- Shift Gate (Open Shift / Active Shift Status / Close Shift & Cash Count)
- POS Home (Quick Top-Up, Play Charge, Card Lookup, Member Registration)
- Member Registration (Name + Phone + Tap New Card + Configurable Card Fee)
- Card Replacement (Search Existing Member + Block Lost Card + Tap New Card + Fee)
- Wahana Selection & NFC Tap-to-Pay (supports rapid sequential taps for multi-guest entry + optional qty)
- Transaction Confirmation, Processing & Network-Recovery Retry State
- Transaction Result + Print / Audited Reprint Receipt
- Shift History & Device/Network/App-Version Health Indicator

### 6.2 Blueprint mPOS332 Hardware Validation Gate

Before full POS development, run a **Hardware Spike** on physical Blueprint mPOS332 hardware to verify:
1. Android OS version & Play Services / APK installation method.
2. Standard Android `NfcAdapter` availability vs vendor SDK/AIDL for MIFARE Classic 1K UID reading and RF tag-removal detection.
3. Built-in thermal printer integration (ESC/POS protocol or vendor SDK), paper-out/cover-open status events, and receipt formatting.

---

## 7. Owner Web Dashboard (Inertia + Svelte + shadcn-svelte)

All screens, data tables, dialogs, sheets, forms, badges, alerts, charts, and navigation use **`shadcn-svelte`** components and Tailwind CSS.

**Navigation structure:**
- **Dashboard:** Overview, Analytics & Anomalies
- **Shifts:** Active Shifts, Shift History & Cash Reconciliation
- **Members:** All Members, Register Member, Member Cards
- **Wallet:** Wallet Overview, Top-Up, Immutable Ledger, Reconciliation Status
- **Transactions:** All Transactions, Refunds / Reversals
- **Wahana:** Wahana List, Categories, Pricing Rules
- **Reports:** Revenue Report, Top-Up Report, Card Fee Report, Wahana Report, Shift & Cashier Report, Member Report
- **Staff & Access:** Staff, Roles & Permissions
- **Devices:** POS Terminals & Pairing
- **Settings:** Playground Profile, Card Pricing (Issuance/Replacement Free or Custom), Transaction & Balance Limits, Receipt Settings, Audit Logs

---

## 8. API Design (`/api/v1`)

- **Auth & Pairing:** `POST /devices/pair`, `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`, `GET /health`
- **Shifts:** `GET /shifts/current`, `POST /shifts/open`, `POST /shifts/close`, `GET /shifts/{id}/summary`
- **Members:** `GET /members`, `POST /members`, `GET /members/{id}`, `PATCH /members/{id}`, `POST /members/{id}/suspend`
- **Cards:** `POST /cards/lookup`, `POST /members/{id}/cards`, `POST /cards/{id}/block`, `POST /cards/{id}/replace`, `GET /members/{id}/cards`
- **Wallet:** `GET /members/{id}/wallet`, `POST /wallet/topups`, `GET /members/{id}/wallet/ledger`, `POST /wallet/adjustments`
- **Wahana:** `GET /wahana`, `POST /wahana`, `PATCH /wahana/{id}`
- **Transactions:** `POST /transactions/play`, `GET /transactions`, `GET /transactions/{id}`, `GET /transactions/by-idempotency/{key}`, `POST /transactions/{id}/refund`, `POST /transactions/{id}/reverse`
- **Reports & Devices:** `GET /reports/*`, `GET /devices`, `POST /devices/{id}/revoke`, `POST /devices/heartbeat`

All financial & card-replacement write endpoints require `Idempotency-Key` header, active device token, active staff Sanctum token, and standardized JSON error codes.

---

## 9. Production Readiness, Testing & Operations

- **Mandatory Test Suite:**
  - Parallel concurrency debit tests (verifying zero negative balance and strict serializability via `FOR UPDATE`).
  - Idempotency tests (replay on identical hash, `409` on payload mismatch, lock timeout handling).
  - Sequential multi-tap tests (2 taps with distinct idempotency keys deduct twice accurately; 1 retried key deducts once).
  - Shift cash reconciliation & card fee accounting tests.
  - RBAC policy tests across all roles and endpoints.
- **Backup & Disaster Recovery:**
  - Automated encrypted PostgreSQL backups (`pg_dump` + WAL archiving off-site), RPO ≤ 1 hour, RTO ≤ 2 hours, monthly tested restore drill.
- **Observability:**
  - Structured JSON logs (`request_id`, `device_id`, `user_id`, `shift_id`), `/api/v1/health` (DB/Redis/Disk checks), scheduled `ledger:reconcile` alert on mismatch.
- **Emergency Offline SOP:**
  - Documented counter SOP when internet/server is temporarily unreachable (manual sequential voucher log reconciled by Supervisor once back online).

---

## 10. MVP Delivery Phases & Acceptance Criteria

### Phase 1 — Foundation & Hardware Spike
- Physical validation spike on Blueprint mPOS332 (NFC UID + thermal printer).
- Laravel 13 project with Inertia.js, Svelte 5, `shadcn-svelte`, PostgreSQL (UUID v7), dual device+staff auth, RBAC policies, and OpenAPI docs.
- Staff, POS device pairing/revocation, Wahana CRUD, and Playground Settings (including configurable card issuance/replacement pricing).
- **Acceptance:** Owner/Admin can log into Svelte dashboard, configure card pricing, create staff/wahana, pair & revoke a POS device, and mPOS332 successfully reads a MIFARE Classic UID and prints a test receipt.

### Phase 2 — Members, Cards, Mandatory Shifts & Wallet Ledger
- Member registration (mandatory name + phone) + NFC card issuance (free or paid fee) + lost-card blocking & replacement keeping existing member balance intact.
- Mandatory cashier shift open/close with physical cash declaration & variance calculation.
- Immutable `wallet_ledger`, idempotent top-up engine, and automated reconciliation job.
- **Acceptance:** Cashier opens shift, registers a member, collects configured card fee (or Rp 0), tops up wallet idempotently, replaces a lost card without losing balance, and closes shift with exact cash reconciliation.

### Phase 3 — Cashless Play, Multi-Tap POS & Refunds
- Atomic `POST /transactions/play` with `FOR UPDATE` locking, server price snapshot, and network-retry recovery.
- Flutter Android POS app (Riverpod, GoRouter, Dio) supporting sequential multi-tap entry (1 tap = 1 person, 2 taps = 2 people), receipt printing/reprint, and Supervisor PIN refund/reversal.
- **Acceptance:** Operator selects wahana, taps a card twice consecutively for 2 guests (deducting 2x price accurately), retries safely over simulated packet loss without double-charging, and Supervisor can execute a PIN-authorized refund.

### Phase 4 — Owner Analytics, Hardening & Production Launch
- Owner Dashboard KPIs & charts separating Top-Up Liability, Play Revenue, Card Fee Revenue, and Shift Cash Variances; CSV export with audit trail.
- Rate limiting, velocity anomaly alerts, concurrency/RBAC test suite passing 100%, automated encrypted PostgreSQL backup + verified restore test, and emergency downtime SOP training.
- **Acceptance:** Automated tests pass under concurrent load, `ledger:reconcile` reports zero discrepancy across all wallets/shifts, backup restore succeeds on staging, and system passes security/go-live checklist.
