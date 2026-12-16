<?php

/*
 * Loaded through `-d auto_prepend_file` by `mapit:scan --host`, in its child process only
 * (ADR 0042): gives the server variables of a request for the host before the app boots.
 */

$mapitHost = getenv('MAPIT_HOST');
if (is_string($mapitHost) && $mapitHost !== '') {
    $mapitScheme = getenv('MAPIT_HOST_SCHEME') === 'https' ? 'https' : 'http';
    $mapitParts = explode(':', $mapitHost, 2);
    $_SERVER['HTTP_HOST'] = $mapitHost;
    $_SERVER['SERVER_NAME'] = $mapitParts[0];
    $_SERVER['SERVER_PORT'] = $mapitParts[1] ?? ($mapitScheme === 'https' ? '443' : '80');
    $_SERVER['REQUEST_SCHEME'] = $mapitScheme;
    if ($mapitScheme === 'https') {
        $_SERVER['HTTPS'] = 'on';
    } else {
        unset($_SERVER['HTTPS']);
    }
}

// `-d` replaced whatever auto_prepend_file was configured: load that one too, here in the
// global scope, as PHP would have.
$mapitPrepend = getenv('MAPIT_HOST_PREPEND');
$mapitPrepend = is_string($mapitPrepend) && $mapitPrepend !== '' ? stream_resolve_include_path($mapitPrepend) : false;
unset($mapitHost, $mapitScheme, $mapitParts);
if ($mapitPrepend !== false && $mapitPrepend !== __FILE__) {
    require $mapitPrepend;
}
unset($mapitPrepend);
