<?php

declare(strict_types=1);

namespace App\Enum\Client;

/**
 * Which of the client's email addresses receive invoices; both receive one email together.
 */
enum InvoiceRecipient: string
{
    case Primary   = 'primary';
    case Secondary = 'secondary';
}
