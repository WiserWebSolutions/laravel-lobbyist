<?php

namespace WiserWebSolutions\Lobbyist\Enums;

enum DocumentAvailability: string
{
    case Available = 'available';
    case NonePublished = 'none_published';
    case NotProvided = 'not_provided';
    case NotLoaded = 'not_loaded';
}
