# `models` fixture: expected model layer (ground truth)

Hand-written. Covers what `shop` does not: `$table`, a `DatabaseNotification` subclass (table `notifications` from the framework parent), `$connection`, `getTable()`, pivots, inherited and
trait relations, two relations to the same model, polymorphic and through relations, `self::class`,
non-literal targets and properties. The abstract `BaseModel`, the enum and `PriceFormatter` are not nodes.
Only `ModelExtractor` output is listed. `Label` overrides `getTable()`, so it maps to no table.

## Nodes

### `model`

| id | defined at |
|---|---|
| `model:App\Billing\Country` | `app/Billing/Country.php:9` |
| `model:App\Models\Alert` | `app/Models/Alert.php:7` |
| `model:App\Models\Comment` | `app/Models/Comment.php:7` |
| `model:App\Models\Label` | `app/Models/Label.php:7` |
| `model:App\Models\Post` | `app/Models/Post.php:7` |
| `model:App\Models\PostTag` | `app/Models/PostTag.php:7` |
| `model:App\Models\Profile` | `app/Models/Profile.php:7` |
| `model:App\Models\Tag` | `app/Models/Tag.php:7` |
| `model:App\Models\User` | `app/Models/User.php:7` |

### `table`

Referenced only (no `file`); `MigrationExtractor` defines them.

| id | defined at |
|---|---|
| `table:comments` | — |
| `table:content.tags` | — |
| `table:countries` | — |
| `table:notifications` | — |
| `table:post_tag` | — |
| `table:posts` | — |
| `table:user_profiles` | — |
| `table:users` | — |

## Edges

### `maps_to_table`

| from | to |
|---|---|
| `model:App\Billing\Country` | `table:countries` |
| `model:App\Models\Alert` | `table:notifications` |
| `model:App\Models\Comment` | `table:comments` |
| `model:App\Models\Post` | `table:posts` |
| `model:App\Models\PostTag` | `table:post_tag` |
| `model:App\Models\Profile` | `table:user_profiles` |
| `model:App\Models\Tag` | `table:content.tags` |
| `model:App\Models\User` | `table:users` |

### `relates_to`

| id | relation | evidence |
|---|---|---|
| `model:App\Billing\Country\|relates_to\|model:App\Models\Post#posts` | `hasManyThrough` | `app/Billing/Country.php:11` |
| `model:App\Models\Label\|relates_to\|model:App\Models\Post#posts` | `morphedByMany` | `app/Models/Label.php:14` |
| `model:App\Models\Post\|relates_to\|model:App\Models\Comment#comments` | `morphMany` | `app/Models/Concerns/HasComments.php:9` |
| `model:App\Models\Post\|relates_to\|model:App\Models\Label#labels` | `morphToMany` | `app/Models/Post.php:21` |
| `model:App\Models\Post\|relates_to\|model:App\Models\Post#replies` | `hasMany` | `app/Models/Post.php:26` |
| `model:App\Models\Post\|relates_to\|model:App\Models\Tag#tags` | `belongsToMany` | `app/Models/Post.php:16` |
| `model:App\Models\Post\|relates_to\|model:App\Models\User#author` | `belongsTo` | `app/Models/Post.php:11` |
| `model:App\Models\Post\|relates_to\|model:App\Models\User#creator` | `belongsTo` | `app/Models/BaseModel.php:11` |
| `model:App\Models\Profile\|relates_to\|model:App\Models\User#owner` | `belongsTo` | `app/Models/Profile.php:15` |
| `model:App\Models\Tag\|relates_to\|model:App\Models\Post#posts` | `hasMany` | `app/Models/Tag.php:13` |
| `model:App\Models\User\|relates_to\|model:App\Models\Post#editedPosts` | `hasMany` | `app/Models/User.php:23` |
| `model:App\Models\User\|relates_to\|model:App\Models\Post#writtenPosts` | `hasMany` | `app/Models/User.php:18` |
| `model:App\Models\User\|relates_to\|model:App\Models\Profile#profile` | `hasOne` | `app/Models/User.php:28` |
