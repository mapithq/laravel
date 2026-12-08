# bindings: interface call ground truth

## Edges

### `calls`

| id | confidence | evidence |
|---|---|---|
| `controller_action:App\Http\Controllers\OrderController@store\|calls\|service:App\Contracts\Mailer#store>send` | certain | `app/Http/Controllers/OrderController.php:20` |
| `controller_action:App\Http\Controllers\OrderController@store\|calls\|service:App\Contracts\Clock#store>now` | certain | `app/Http/Controllers/OrderController.php:21` |
| `controller_action:App\Http\Controllers\OrderController@store\|calls\|service:App\Contracts\Searcher#store>find` | certain | `app/Http/Controllers/OrderController.php:22` |
| `controller_action:App\Http\Controllers\OrderController@store\|calls\|service:App\Contracts\Sms#store>text` | certain | `app/Http/Controllers/OrderController.php:23` |
| `controller_action:App\Http\Controllers\OrderController@store\|calls\|service:App\Contracts\Auditor#store>record` | certain | `app/Http/Controllers/OrderController.php:24` |
| `controller_action:App\Http\Controllers\OrderController@store\|calls\|service:App\Contracts\Exporter#store>export` | certain | `app/Http/Controllers/OrderController.php:25` |
| `controller_action:App\Http\Controllers\OrderController@store\|calls\|service:App\Contracts\Notifier#store>ping` | certain | `app/Http/Controllers/OrderController.php:26` |
| `controller_action:App\Http\Controllers\OrderController@store\|calls\|service:App\Contracts\Gateway#store>charge` | certain | `app/Http/Controllers/OrderController.php:28` |
| `controller_action:App\Http\Controllers\OrderController@store\|calls\|service:App\Contracts\Gateway#store>refund` | certain | `app/Http/Controllers/OrderController.php:30` |
| `controller_action:App\Http\Controllers\OrderController@store\|calls\|service:App\Contracts\Shipper#store>ship` | certain | `app/Http/Controllers/OrderController.php:31` |
| `controller_action:App\Http\Controllers\OrderController@store\|calls\|service:App\Services\Registry#store>get` | certain | `app/Http/Controllers/OrderController.php:28` |
| `service:App\Contracts\Mailer\|calls\|service:App\Services\SmtpMailer#send>send` | certain | `app/Providers/AppServiceProvider.php:29` |
| `service:App\Contracts\Clock\|calls\|service:App\Services\SystemClock#now>now` | certain | `app/Providers/AppServiceProvider.php:24` |
| `service:App\Contracts\Searcher\|calls\|service:App\Services\DbSearcher#find>find` | inferred | `app/Providers/AppServiceProvider.php:31` |
| `service:App\Contracts\Searcher\|calls\|service:App\Services\FakeSearcher#find>find` | inferred | `app/Providers/AppServiceProvider.php:33` |
| `service:App\Contracts\Sms\|calls\|service:App\Services\OnlySms#text>text` | inferred | `app/Services/OnlySms.php:7` |
| `service:App\Contracts\Auditor\|calls\|service:App\Services\FileAuditor#record>record` | certain | `app/Providers/AppServiceProvider.php:36` |
| `service:App\Contracts\Exporter\|calls\|service:App\Services\CsvExporter#export>export` | inferred | `app/Providers/AppServiceProvider.php:39` |
| `service:App\Contracts\Exporter\|calls\|service:App\Services\PdfExporter#export>export` | inferred | `app/Services/PdfExporter.php:7` |
| `service:App\Contracts\Shipper\|calls\|service:App\Services\Courier#ship>ship` | inferred | `app/Services/Courier.php:7` |
| `service:App\Contracts\Gateway\|calls\|service:App\Services\CardGateway#charge>charge` | inferred | `app/Services/CardGateway.php:7` |
| `service:App\Contracts\Gateway\|calls\|service:App\Services\CashGateway#charge>charge` | inferred | `app/Services/CashGateway.php:7` |
| `service:App\Contracts\Gateway\|calls\|service:App\Services\CardGateway#refund>refund` | inferred | `app/Services/CardGateway.php:7` |

## Must not appear

- `LogMailer` and `SpareAuditor`: a readable binding names another class.
- `AbstractGateway`: it cannot be built.
- `CashGateway#refund`: it has no such method.
- `PostNotifier`: `Notifier` is bound to a class outside the app.
