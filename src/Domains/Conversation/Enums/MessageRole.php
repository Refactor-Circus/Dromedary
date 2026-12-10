<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Enums;

/**
 * Who wrote a message of a conversation.
 */
enum MessageRole: string
{
    case User = 'user';
    case Assistant = 'assistant';
}
