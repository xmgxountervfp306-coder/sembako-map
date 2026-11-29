# ERD — Peta Harga & Stok Sembako

```mermaid
erDiagram
    users ||--o{ markets : "mengelola (user_id)"
    regions ||--o{ markets : "memiliki"
    categories ||--o{ commodities : "mengelompokkan"
    markets ||--o{ prices : "memiliki"
    commodities ||--o{ prices : "memiliki"
    markets ||--o{ stocks : "memiliki"
    commodities ||--o{ stocks : "memiliki"
    markets ||--o{ citizen_reports : "menerima"
    commodities ||--o{ citizen_reports : "dilaporkan"
    users ||--o{ prices : "mencatat (recorded_by)"
    users ||--o{ citizen_reports : "memverifikasi (reviewed_by)"
    prices |o--o| citizen_reports : "dihasilkan dari (price_id)"

    users { bigint id PK string name string email UK string password string role bool is_active }
    regions { bigint id PK string name string city }
    markets { bigint id PK bigint region_id FK bigint user_id FK string name string type decimal latitude decimal longitude bool is_active }
    categories { bigint id PK string name UK }
    commodities { bigint id PK bigint category_id FK string name UK string unit decimal reference_price }
    prices { bigint id PK bigint market_id FK bigint commodity_id FK bigint recorded_by FK decimal price date recorded_at string source bool is_above_reference }
    stocks { bigint id PK bigint market_id FK bigint commodity_id FK decimal quantity decimal min_threshold string status }
    citizen_reports { bigint id PK bigint market_id FK bigint commodity_id FK decimal reported_price string stock_status string status bigint reviewed_by FK bigint price_id FK }
```

## Relasi
- **One-to-many**: regions→markets, categories→commodities, markets→prices, commodities→prices, users→markets, markets→citizen_reports.
- **Many-to-many**: markets ↔ commodities melalui tabel pivot `stocks` (membawa atribut `quantity`, `min_threshold`, `status`); `belongsToMany` pada model Market dan Commodity.
- **One-to-one (opsional)**: `citizen_reports.price_id` menautkan satu laporan yang disetujui ke satu catatan harga.
- Tabel bisnis: 7 (regions, markets, categories, commodities, prices, stocks, citizen_reports) + users untuk akun.
- Indeks/unik: `prices(market_id, commodity_id, recorded_at)` unik; `stocks(market_id, commodity_id)` unik.
