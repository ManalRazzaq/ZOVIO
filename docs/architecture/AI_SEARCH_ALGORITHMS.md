# ZOVIO AI Delivery Route & State-Space Search Algorithms

This document details the **Problem Formulation**, **State Space**, **Admissible Heuristic**, and **Verified Test Results** for **BFS**, **DFS**, **UCS**, and **A\*** implemented in [api/ai-route-search.php](../../api/ai-route-search.php) and visualized in [ai-route-planner.php](../../ai-route-planner.php).

> [!NOTE]
> All distances (km) and delivery times (`8 min prep + 3.5 min/km`) are **sample estimates** modeled for Karachi delivery zones.

---

## 1. Problem Formulation
- **Initial State:** `SMCHS` (ZOVIO Kitchen Hub, coordinates `(0.0, 0.0)`).
- **State Space:** 10 connected Karachi delivery zones (`SMCHS`, `PECHS`, `Bahadurabad`, `Shahrah-e-Faisal`, `Saddar`, `Clifton`, `DHA Phase 5`, `DHA Phase 6`, `Gulshan-e-Iqbal`, `North Nazimabad`).
- **Actions / Transitions:** Bidirectional weighted road segments between adjacent zones.
- **Goal Test:** Current expanded zone equals the selected destination zone.
- **Path Cost $g(n)$:** Cumulative sample road distance in kilometers ($\text{km}$).
- **Heuristic $h(n)$ (for A\*):** Euclidean straight-line distance from zone $n$ to the goal zone:
  $$h(n) = \sqrt{(x_n - x_{\text{goal}})^2 + (y_n - y_{\text{goal}})^2}$$
  **Admissibility Guarantee:** Every road edge weight $w(u, v)$ in `getZovioDeliveryGraph()` is strictly $\ge$ the Euclidean distance between $u$ and $v$. By the triangle inequality, $h(n) \le \text{true shortest road cost}(n, \text{goal})$ for all $n$.

---

## 2. Verified Test Results (`api/ai-route-search.php`)

### Test Case A: `SMCHS -> DHA Phase 6`
| Algorithm | Path Found | Nodes Expanded | Hops | Sample Cost $g(n)$ | Est. Time |
|---|---|---:|---:|---:|---:|
| **BFS** | `SMCHS -> Shahrah-e-Faisal -> DHA Phase 6` | 9 | 2 | 11.3 km | ~48 min |
| **DFS** | `SMCHS -> PECHS -> Bahadurabad -> Gulshan-e-Iqbal -> Shahrah-e-Faisal -> DHA Phase 6` | 6 | 5 | 20.1 km | ~78 min |
| **UCS** | `SMCHS -> DHA Phase 5 -> DHA Phase 6` | 9 | 2 | **9.4 km** | ~41 min |
| **A\*** | `SMCHS -> DHA Phase 5 -> DHA Phase 6` | **5** | 2 | **9.4 km** | ~41 min |

### Test Case B: `SMCHS -> North Nazimabad`
| Algorithm | Path Found | Nodes Expanded | Hops | Sample Cost $g(n)$ | Est. Time |
|---|---|---:|---:|---:|---:|
| **BFS** | `SMCHS -> PECHS -> Bahadurabad -> North Nazimabad` | 10 | 3 | 10.6 km | ~45 min |
| **DFS** | `SMCHS -> PECHS -> Bahadurabad -> Gulshan-e-Iqbal -> North Nazimabad` | 10 | 4 | 12.9 km | ~53 min |
| **UCS** | `SMCHS -> PECHS -> Bahadurabad -> North Nazimabad` | 10 | 3 | **10.6 km** | ~45 min |
| **A\*** | `SMCHS -> PECHS -> Bahadurabad -> North Nazimabad` | **5** | 3 | **10.6 km** | ~45 min |

**Key Observation:** Both **UCS** and **A\*** find the optimal minimum-cost route ($9.4\text{ km}$ and $10.6\text{ km}$), while **A\*** expands significantly fewer nodes ($5$ vs $9$–$10$) thanks to its admissible Euclidean heuristic.
