<?php

namespace AbdullahDheir\Mapit\Inertia\Scan;

/** What a client file holds that the graph needs: its elements, and what it pulls in. */
final readonly class ClientFile
{
    /**
     * @param  list<ClientElement>  $elements
     * @param  array<string, array{imported: string, spec: string, line: int}>  $imports  by local name
     * @param  list<array{name: string, line: int}>  $tags  every element name used in the markup
     * @param  list<array{local: string|null, spec: string|null, line: int}>  $layouts  what the file says is its layout, by local name or by module
     */
    public function __construct(
        public array $elements,
        public array $imports = [],
        public array $tags = [],
        public array $layouts = [],
    ) {}
}
