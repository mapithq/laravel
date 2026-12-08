<?php

// Stand-ins for Livewire, which is not a dependency: a full-page component's
// `__invoke` comes from a trait in the package's own file, not from the app's class.

namespace Livewire {
    if (! class_exists(Component::class)) {
        require_once __DIR__.'/HandlesPageComponents.php';

        abstract class Component
        {
            use HandlesPageComponents;
        }
    }
}
