# externals: external API ground truth

## Nodes

### `external_api`

| id | used by |
|---|---|
| `external_api:service:crm` | `LeadController@store`, `SyncLeads` |
| `external_api:hooks.example.com` | `LeadController@store`, `SyncLeads` |
| `external_api:service:geo` | `LeadController@store`, `SyncLeads` |
| `external_api:search.example.com` | `LeadController@index` |
| `external_api:status.example.com` | `LeadController@index` |
| `external_api:config:app.feed_url` | `LeadController@index` |
| `external_api:service:stripe` | `LeadController@store` |
| `external_api:service:twilio` | `LeadController@store` |
| `external_api:service:aws-s3` | `LeadController@store` |

## Edges

### `requests_external`

| id | confidence | evidence |
|---|---|---|
| `service:App\Services\Crm\|requests_external\|external_api:service:crm#push>` | inferred | `app/Services/Crm.php:23` |
| `service:App\Services\Crm\|requests_external\|external_api:hooks.example.com#push>` | certain | `app/Services/Crm.php:25` |
| `service:App\Services\Crm\|requests_external\|external_api:service:geo#push>` | inferred | `app/Services/Crm.php:26` |
| `service:App\Services\Crm\|requests_external\|external_api:search.example.com#pull>` | certain | `app/Services/Crm.php:32` |
| `service:App\Services\Crm\|requests_external\|external_api:status.example.com#pull>` | certain | `app/Services/Crm.php:33` |
| `service:App\Services\Crm\|requests_external\|external_api:config:app.feed_url#pull>` | inferred | `app/Services/Crm.php:34` |
| `service:App\Services\Billing\|requests_external\|external_api:service:stripe#charge>` | certain | `app/Services/Billing.php:15` |
| `service:App\Services\Billing\|requests_external\|external_api:service:twilio#charge>` | certain | `app/Services/Billing.php:21` |
| `service:App\Services\Files\|requests_external\|external_api:service:aws-s3#save>` | certain | `app/Services/Files.php:12` |

## Must not appear

- No node for `services.unused`: nothing calls it.
- No edge for `Storage::disk('local')`, for `Storage::put()` (the default disk comes from `env()`), or for `->url()`.
- No `env()` value or default anywhere in the graph.
