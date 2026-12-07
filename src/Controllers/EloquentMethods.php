<?php

namespace AbdullahDheir\Mapit\Controllers;

/** Which Eloquent method names read and which write. Names are compared lower-cased. */
final class EloquentMethods
{
    private const WRITE = [
        'create', 'createquietly', 'forcecreate', 'createorfirst', 'firstorcreate', 'updateorcreate', 'incrementorcreate',
        'createmany', 'savemany', 'save', 'savequietly', 'saveorfail', 'push', 'touch',
        'update', 'updatequietly', 'updateorfail', 'updateorinsert', 'upsert', 'increment', 'decrement',
        'insert', 'insertorignore', 'insertgetid', 'insertusing',
        'delete', 'deletequietly', 'deleteorfail', 'forcedelete', 'destroy', 'truncate', 'restore',
    ];

    private const READ = [
        'query', 'newquery', 'on', 'all', 'get', 'find', 'findmany', 'findorfail', 'findornew', 'findor',
        'first', 'firstorfail', 'firstor', 'firstwhere', 'firstornew', 'sole', 'value', 'pluck',
        'select', 'selectraw', 'distinct', 'join', 'leftjoin', 'groupby', 'limit', 'take', 'skip', 'offset',
        'orderby', 'orderbydesc', 'latest', 'oldest', 'inrandomorder', 'when', 'search',
        'with', 'withcount', 'without', 'withtrashed', 'onlytrashed', 'withoutglobalscope', 'withoutglobalscopes',
        'has', 'doesnthave', 'lockforupdate', 'sharedlock',
        'count', 'exists', 'doesntexist', 'sum', 'avg', 'min', 'max',
        'paginate', 'simplepaginate', 'cursorpaginate', 'cursor', 'chunk', 'chunkbyid', 'lazy', 'each',
    ];

    /** Calls on a loaded model that query the database again. */
    private const INSTANCE_READ = ['load', 'loadmissing', 'loadcount', 'fresh', 'refresh'];

    /** Never touch the database by themselves. */
    private const NEUTRAL = ['make', 'factory', 'gettable', 'observe'];

    /** The result is one model: what follows are instance calls. */
    private const ONE_MODEL = [
        'find', 'findorfail', 'findornew', 'first', 'firstorfail', 'firstwhere', 'sole', 'make',
        'create', 'forcecreate', 'createorfirst', 'firstorcreate', 'firstornew', 'updateorcreate',
    ];

    /** The result is no longer a builder: the chain ends. */
    private const RESULT = [
        'get', 'all', 'findmany', 'pluck', 'value', 'count', 'exists', 'doesntexist', 'sum', 'avg', 'min', 'max',
        'paginate', 'simplepaginate', 'cursorpaginate', 'cursor', 'lazy',
    ];

    public static function isWrite(string $method): bool
    {
        return in_array(strtolower($method), self::WRITE, true);
    }

    public static function isRead(string $method): bool
    {
        $method = strtolower($method);

        return in_array($method, self::READ, true) || str_starts_with($method, 'where') || str_starts_with($method, 'orwhere');
    }

    public static function isInstanceRead(string $method): bool
    {
        return in_array(strtolower($method), self::INSTANCE_READ, true);
    }

    public static function isNeutral(string $method): bool
    {
        return in_array(strtolower($method), self::NEUTRAL, true);
    }

    public static function returnsOneModel(string $method): bool
    {
        return in_array(strtolower($method), self::ONE_MODEL, true);
    }

    public static function endsChain(string $method): bool
    {
        return in_array(strtolower($method), self::RESULT, true);
    }
}
