<a href="/open">Open</a>
@role('admin')
    <a href="/role">Role</a>
    @include('partials.admin')
@endrole
@hasrole('editor', 'web')
    <a href="/hasrole">HasRole</a>
@elsehasrole('author')
    <a href="/elsehasrole">ElseHasRole</a>
@else
    <a href="/otherwise">Otherwise</a>
@endhasrole
@hasanyrole('admin|editor')
    <a href="/any">Any</a>
@endhasanyrole
@hasallroles(['admin', 'editor'])
    <a href="/all">All</a>
@endhasallroles
@unlessrole('admin')
    <a href="/unless">Unless</a>
@endunlessrole
@haspermission('publish')
    <a href="/permission">Permission</a>
@endhaspermission
@role($dynamic)
    <a href="/dynamic">Dynamic</a>
@endrole
@role('admin')
    @include('partials.shared')
@endrole
@include('partials.shared')
<a href="/after">After</a>
