<?php

namespace App\Enums;

/**
 * Who an account is on Arcadia (`users.role`). The owner edits the guides; a reader reads the ones
 * assigned to their email. Every new account is a reader — the column's default — and an admin is
 * made only by setting it: the seeder, or by hand.
 */
enum Role: string
{
    case ADMIN = 'admin';
    case READER = 'reader';
}
