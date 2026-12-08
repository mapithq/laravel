# `events` fixture: events, jobs, notifications, mail and the scheduler (ground truth)

Hand-written. Listeners come from `$listen`, `Event::listen()` and discovery. Not edges:
the wildcard `Event::listen('order.*', …)`, `notify($event->notification)` (unknown
class) and `ShippingHandlers::helper` (not a `handle*` method). A closure or
`exec` task has no node; it is only listed on the scheduler.

## Nodes

### `event`

| id | defined at |
|---|---|
| `event:App\Events\OrderPlaced` | `app/Events/OrderPlaced.php:7` |
| `event:App\Events\OrderShipped` | `app/Events/OrderShipped.php:7` |
| `event:App\Events\UserRegistered` | `app/Events/UserRegistered.php:5` |

### `listener`

| id | defined at |
|---|---|
| `listener:App\Listeners\AuditLog` | `app/Listeners/AuditLog.php:7` |
| `listener:App\Listeners\GreetUser` | `app/Listeners/GreetUser.php:7` |
| `listener:App\Listeners\Multi` | `app/Listeners/Multi.php:8` |
| `listener:App\Listeners\SendInvoice` | `app/Listeners/SendInvoice.php:10` |
| `listener:App\Listeners\ShippingHandlers` | `app/Listeners/ShippingHandlers.php:7` |
| `listener:App\Listeners\Stats` | `app/Listeners/Stats.php:5` |
| `listener:App\Support\Welcomer` | `app/Support/Welcomer.php:9` |
| `listener:closure@app/Providers/AppServiceProvider.php:19` | `app/Providers/AppServiceProvider.php:19` |

### `job`

| id | defined at |
|---|---|
| `job:App\Jobs\ProcessOrder` | `app/Jobs/ProcessOrder.php:10` |
| `job:App\Jobs\SyncUsers` | `app/Jobs/SyncUsers.php:10` |

### `notification`

| id | defined at |
|---|---|
| `notification:App\Notifications\InvoicePaid` | `app/Notifications/InvoicePaid.php:10` |
| `notification:App\Notifications\SystemAlert` | `app/Notifications/SystemAlert.php:7` |

### `mailable`

| id | defined at |
|---|---|
| `mailable:App\Mail\WelcomeMail` | `app/Mail/WelcomeMail.php:8` |

### `command`

| id | defined at |
|---|---|
| `command:horizon:snapshot` | — |
| `command:orders:prune` | `app/Console/Commands/PruneOrders.php:7` |
| `command:queue:prune-batches` | — |
| `command:reports:send` | `app/Console/Commands/SendReports.php:7` |

### `scheduler`

| id | defined at |
|---|---|
| `scheduler:schedule` | `app/Console/Kernel.php:14` |

## Edges

### `listens`

| from | to |
|---|---|
| `listener:App\Listeners\AuditLog` | `event:App\Events\OrderPlaced` |
| `listener:App\Listeners\GreetUser` | `event:App\Events\UserRegistered` |
| `listener:App\Listeners\Multi` | `event:App\Events\OrderPlaced` |
| `listener:App\Listeners\Multi` | `event:App\Events\OrderShipped` |
| `listener:App\Listeners\SendInvoice` | `event:App\Events\OrderPlaced` |
| `listener:App\Listeners\ShippingHandlers` | `event:App\Events\OrderShipped` |
| `listener:App\Listeners\Stats` | `event:App\Events\OrderPlaced` |
| `listener:App\Support\Welcomer` | `event:App\Events\UserRegistered` |
| `listener:closure@app/Providers/AppServiceProvider.php:19` | `event:App\Events\OrderShipped` |

### `dispatches`

| from | to |
|---|---|
| `listener:App\Listeners\SendInvoice` | `notification:App\Notifications\InvoicePaid` |
| `listener:App\Listeners\GreetUser` | `notification:App\Notifications\SystemAlert` |
| `listener:App\Support\Welcomer` | `mailable:App\Mail\WelcomeMail` |
| `listener:closure@app/Providers/AppServiceProvider.php:19` | `notification:App\Notifications\SystemAlert` |
| `job:App\Jobs\SyncUsers` | `notification:App\Notifications\SystemAlert` |
| `job:App\Jobs\ProcessOrder` | `event:App\Events\OrderShipped` |

### `calls`

| from | to |
|---|---|
| `listener:App\Listeners\AuditLog` | `service:App\Services\Auditor` |

### `writes`

| from | to |
|---|---|
| `listener:App\Listeners\SendInvoice` | `model:App\Models\Invoice` |
| `job:App\Jobs\ProcessOrder` | `model:App\Models\Invoice` |
| `service:App\Services\Auditor` | `model:App\Models\Invoice` |

### `reads`

| from | to |
|---|---|
| `job:App\Jobs\SyncUsers` | `model:App\Models\User` |

### `schedules`

| from | to |
|---|---|
| `scheduler:schedule` | `command:horizon:snapshot` |
| `scheduler:schedule` | `command:orders:prune` |
| `scheduler:schedule` | `command:queue:prune-batches` |
| `scheduler:schedule` | `command:reports:send` |
| `scheduler:schedule` | `job:App\Jobs\ProcessOrder` |
| `scheduler:schedule` | `job:App\Jobs\SyncUsers` |
