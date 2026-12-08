<?php

namespace AbdullahDheir\Mapit\Graph;

enum NodeType: string
{
    case Page = 'page';
    case UiElement = 'ui_element';
    case Route = 'route';
    case ControllerAction = 'controller_action';
    case FormRequest = 'form_request';
    case Service = 'service';
    case Model = 'model';
    case Table = 'table';
    case Event = 'event';
    case Listener = 'listener';
    case Job = 'job';
    case Notification = 'notification';
    case Mailable = 'mailable';
    case Command = 'command';
    case Scheduler = 'scheduler';
    case Policy = 'policy';
    case Middleware = 'middleware';
    case ExternalApi = 'external_api';
    case Panel = 'panel';
    case Resource = 'resource';

    /** Types whose id key is a PHP class name, compared case-insensitively. */
    public function isClassKeyed(): bool
    {
        return match ($this) {
            self::ControllerAction, self::FormRequest, self::Service, self::Model,
            self::Event, self::Listener, self::Job, self::Policy,
            self::Notification, self::Mailable, self::Resource => true,
            default => false,
        };
    }

    public function prefix(): string
    {
        return $this->value.':';
    }

    public static function fromId(string $id): self
    {
        $type = self::tryFrom(strstr($id, ':', true) ?: '');

        return $type ?? throw new \InvalidArgumentException("Node id has no known type prefix: {$id}");
    }
}
