# Introduction

A coin-operated vending machine: insert coins, buy a product with change, return coins, and service the machine. All amounts are integer cents.

<aside>
    <strong>Base URL</strong>: <code>http://localhost:8000</code>
</aside>

    The Vending Machine API lets a customer insert coins, buy a product with change,
    or get their coins back, and lets a technician restock the machine and its change float.

    All monetary values are **integer cents** (65 = 0.65). The machine accepts coin
    denominations of 5, 10, 25 and 100 cents. Endpoints are grouped by role: **Customer**
    operations and the technician-only **Technician** operation.

