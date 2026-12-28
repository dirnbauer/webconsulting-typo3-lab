<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Check;

/** The five groups of the backend screen. A site's own checks use one of them. */
enum Area: string
{
    case Updates = 'updates';
    case Links = 'links';
    case Security = 'security';
    case Content = 'content';
    case Operation = 'operation';
}
