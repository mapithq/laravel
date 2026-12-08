# `filament-admin` fixture: expected Filament layer (ground truth)

Hand-written. One panel; a Filament 4 style resource (form in its own class, record and
toolbar actions, an overridden update), a Filament 3 style resource (custom slug,
`canCreate` false), a custom page and the package's dashboard. `delete` appears twice
on the post list (record and bulk), so the second is `delete~2`. No edge is expected
for an ability the policy does not declare.

## Nodes

### `panel`

| id | defined at |
|---|---|
| `panel:admin` | `app/Providers/Filament/AdminPanelProvider.php:13` |

### `resource`

| id | defined at |
|---|---|
| `resource:App\Filament\Resources\CommentResource` | `app/Filament/Resources/CommentResource.php:14` |
| `resource:App\Filament\Resources\Posts\PostResource` | `app/Filament/Resources/Posts/PostResource.php:24` |

### `route`

| id | name |
|---|---|
| `route:GET:/admin` | `filament.admin.pages.dashboard` |
| `route:GET:/admin/feedback` | `filament.admin.resources.feedback.index` |
| `route:GET:/admin/posts` | `filament.admin.resources.posts.index` |
| `route:GET:/admin/posts/create` | `filament.admin.resources.posts.create` |
| `route:GET:/admin/posts/{record}` | `filament.admin.resources.posts.view` |
| `route:GET:/admin/posts/{record}/edit` | `filament.admin.resources.posts.edit` |
| `route:GET:/admin/reports` | `filament.admin.pages.reports` |

### `ui_element`

| id | label |
|---|---|
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:archive` | `Archive` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:create` | `Create` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:delete` | `Delete` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:delete~2` | `Delete` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:edit` | `Edit` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:publish` | `Publish now` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\CreatePost:form:POST:create` | `Create` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\EditPost:form:POST:save` | `Save changes` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ViewPost:button:POST:republish` | `Republish` |
| `ui_element:livewire::App\Filament\Resources\CommentResource\Pages\ManageComments:button:POST:approve` | `Approve` |
| `ui_element:livewire::App\Filament\Resources\CommentResource\Pages\ManageComments:button:POST:delete` | `Delete` |
| `ui_element:livewire::App\Filament\Pages\Reports:button:POST:export` | `Export` |
| `ui_element:livewire::App\Filament\Pages\Reports:button:POST:purge` | `Purge` |

## Edges

### `registers`

| from | to |
|---|---|
| `panel:admin` | `resource:App\Filament\Resources\CommentResource` |
| `panel:admin` | `resource:App\Filament\Resources\Posts\PostResource` |
| `panel:admin` | `page:livewire::App\Filament\Pages\Reports` |
| `panel:admin` | `page:livewire::Filament\Pages\Dashboard` |
| `resource:App\Filament\Resources\CommentResource` | `page:livewire::App\Filament\Resources\CommentResource\Pages\ManageComments` |
| `resource:App\Filament\Resources\Posts\PostResource` | `page:livewire::App\Filament\Resources\Posts\Pages\CreatePost` |
| `resource:App\Filament\Resources\Posts\PostResource` | `page:livewire::App\Filament\Resources\Posts\Pages\EditPost` |
| `resource:App\Filament\Resources\Posts\PostResource` | `page:livewire::App\Filament\Resources\Posts\Pages\ListPosts` |
| `resource:App\Filament\Resources\Posts\PostResource` | `page:livewire::App\Filament\Resources\Posts\Pages\ViewPost` |

### `manages`

| from | to |
|---|---|
| `resource:App\Filament\Resources\CommentResource` | `model:App\Models\Comment` |
| `resource:App\Filament\Resources\Posts\PostResource` | `model:App\Models\Post` |

### `renders`

| from | to |
|---|---|
| `route:GET:/admin` | `page:livewire::Filament\Pages\Dashboard` |
| `route:GET:/admin/feedback` | `page:livewire::App\Filament\Resources\CommentResource\Pages\ManageComments` |
| `route:GET:/admin/posts` | `page:livewire::App\Filament\Resources\Posts\Pages\ListPosts` |
| `route:GET:/admin/posts/create` | `page:livewire::App\Filament\Resources\Posts\Pages\CreatePost` |
| `route:GET:/admin/posts/{record}` | `page:livewire::App\Filament\Resources\Posts\Pages\ViewPost` |
| `route:GET:/admin/posts/{record}/edit` | `page:livewire::App\Filament\Resources\Posts\Pages\EditPost` |
| `route:GET:/admin/reports` | `page:livewire::App\Filament\Pages\Reports` |

### `triggers`

| from | to |
|---|---|
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:publish` | `controller_action:closure@app/Filament/Resources/Posts/PostResource.php:44` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:archive` | `controller_action:closure@app/Filament/Resources/Posts/PostResource.php:49` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ViewPost:button:POST:republish` | `controller_action:closure@app/Filament/Resources/Posts/Pages/ViewPost.php:17` |
| `ui_element:livewire::App\Filament\Resources\CommentResource\Pages\ManageComments:button:POST:approve` | `controller_action:closure@app/Filament/Resources/CommentResource.php:35` |
| `ui_element:livewire::App\Filament\Pages\Reports:button:POST:purge` | `controller_action:closure@app/Filament/Pages/Reports.php:15` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\CreatePost:form:POST:create` | `controller_action:App\Filament\Resources\Posts\Pages\CreatePost@create` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\EditPost:form:POST:save` | `controller_action:App\Filament\Resources\Posts\Pages\EditPost@save` |
| `ui_element:livewire::App\Filament\Pages\Reports:button:POST:export` | `controller_action:closure@app/Filament/Actions/ExportActions.php:13` |

### `calls`

| from | to |
|---|---|
| `controller_action:closure@app/Filament/Resources/Posts/PostResource.php:44` | `service:App\Services\PublishingService` |
| `controller_action:closure@app/Filament/Resources/Posts/Pages/ViewPost.php:17` | `service:App\Services\PublishingService` |
| `controller_action:App\Filament\Resources\Posts\Pages\EditPost@save` | `service:App\Services\PublishingService` |

### `writes`

| from | to |
|---|---|
| `controller_action:closure@app/Filament/Resources/Posts/PostResource.php:49` | `model:App\Models\Post` |
| `controller_action:closure@app/Filament/Resources/CommentResource.php:35` | `model:App\Models\Comment` |
| `controller_action:closure@app/Filament/Pages/Reports.php:15` | `model:App\Models\Post` |
| `controller_action:App\Filament\Resources\Posts\Pages\CreatePost@create` | `model:App\Models\Post` |
| `service:App\Services\PublishingService` | `model:App\Models\Post` |
| `controller_action:closure@app/Filament/Actions/ExportActions.php:13` | `model:App\Models\Post` |

### `navigates_to`

| from | to |
|---|---|
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:create` | `route:GET:/admin/posts/create` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:edit` | `route:GET:/admin/posts/{record}/edit` |

### `authorized_by`

| from | to | ability |
|---|---|---|
| `route:GET:/admin/feedback` | `policy:App\Policies\CommentPolicy` | `viewAny` |
| `route:GET:/admin/posts` | `policy:App\Policies\PostPolicy` | `viewAny` |
| `route:GET:/admin/posts/create` | `policy:App\Policies\PostPolicy` | `create` |
| `route:GET:/admin/posts/{record}` | `policy:App\Policies\PostPolicy` | `view` |
| `route:GET:/admin/posts/{record}/edit` | `policy:App\Policies\PostPolicy` | `update` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:create` | `policy:App\Policies\PostPolicy` | `create` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:delete` | `policy:App\Policies\PostPolicy` | `delete` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:edit` | `policy:App\Policies\PostPolicy` | `update` |
| `ui_element:livewire::App\Filament\Resources\Posts\Pages\ListPosts:button:POST:publish` | `policy:App\Policies\PostPolicy` | `publish` |
