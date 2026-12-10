<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Mcp;

use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Laravel\Mcp\Server\Tool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\AskQuestionTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\CancelAnswerTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\DeleteConversationTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\ListConversationsTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\ShowAnswerTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\ShowConversationTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\VerifyAnswerTool;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools\CreateDashboardTool;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools\DeleteDashboardTool;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools\ListDashboardsTool;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools\PinChartTool;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools\ShowChartTool;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools\ShowDashboardTool;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools\UnpinChartTool;
use RefactorCircus\Dromedary\Domains\Dashboard\Mcp\Tools\UpdateDashboardTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\CreateDefinitionTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\CreateTableNoteTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\CreateVerifiedQueryTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\DeleteDefinitionTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\DeleteTableNoteTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\DeleteVerifiedQueryTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\ListDefinitionsTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\ListTableNotesTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\ListVerifiedQueriesTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\ShowDefinitionTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\ShowVerifiedQueryTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\UpdateDefinitionTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\UpdateTableNoteTool;
use RefactorCircus\Dromedary\Domains\Knowledge\Mcp\Tools\UpdateVerifiedQueryTool;
use RefactorCircus\Dromedary\Domains\Source\Mcp\Tools\ListSourcesTool;
use RefactorCircus\Dromedary\Domains\Source\Mcp\Tools\ShowSourceTool;
use RefactorCircus\Keystone\Mcp\Server;

#[Name('Dromedary')]
#[Version('1.0.0')]
#[Instructions(
    'Ask questions in plain English about the configured data sources. ask-question-tool starts an analysis and answers at once '.
    'with a pending answer; poll show-answer-tool with its id until status is answered, failed or cancelled. An answer holds the '.
    'written analysis, the steps the analyst took (with their query) and any charts. Every query is read-only. Definitions, verified '.
    'queries and table notes teach the analyst what a source means; dashboards hold pinned charts that re-run their query when viewed.',
)]
final class DromedaryServer extends Server
{
    /**
     * @var array<int, class-string<Tool>>
     */
    public const array TOOLS = [
        ListSourcesTool::class,
        ShowSourceTool::class,
        ListConversationsTool::class,
        AskQuestionTool::class,
        ShowConversationTool::class,
        DeleteConversationTool::class,
        ShowAnswerTool::class,
        CancelAnswerTool::class,
        VerifyAnswerTool::class,
        ListDefinitionsTool::class,
        CreateDefinitionTool::class,
        ShowDefinitionTool::class,
        UpdateDefinitionTool::class,
        DeleteDefinitionTool::class,
        ListVerifiedQueriesTool::class,
        CreateVerifiedQueryTool::class,
        ShowVerifiedQueryTool::class,
        UpdateVerifiedQueryTool::class,
        DeleteVerifiedQueryTool::class,
        ListTableNotesTool::class,
        CreateTableNoteTool::class,
        UpdateTableNoteTool::class,
        DeleteTableNoteTool::class,
        ShowChartTool::class,
        ListDashboardsTool::class,
        CreateDashboardTool::class,
        ShowDashboardTool::class,
        UpdateDashboardTool::class,
        DeleteDashboardTool::class,
        PinChartTool::class,
        UnpinChartTool::class,
    ];

    /**
     * @var array<int, class-string<Tool>|Tool>
     */
    protected array $tools = self::TOOLS;
}
