# `policies` fixture: expected policy layer (ground truth)

Hand-written. A policy found by convention that inherits `before()`, one registered in
`$policies` under a name no convention matches, and one that governs no model. The
abstract `BasePolicy` is not a node.

## Nodes

### `policy`

| id | defined at |
|---|---|
| `policy:App\Policies\BillingRules` | `app/Policies/BillingRules.php:5` |
| `policy:App\Policies\DashboardPolicy` | `app/Policies/DashboardPolicy.php:5` |
| `policy:App\Policies\PostPolicy` | `app/Policies/PostPolicy.php:5` |

## Edges

### `governs`

| from | to |
|---|---|
| `policy:App\Policies\BillingRules` | `model:App\Models\Invoice` |
| `policy:App\Policies\PostPolicy` | `model:App\Models\Post` |
