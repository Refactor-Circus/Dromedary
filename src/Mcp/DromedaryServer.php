<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Mcp;

use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Server\Tool;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools\ListChartsTool;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools\SaveAnswerResultTool;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools\SaveChartTool;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools\ShowChartTool;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools\UnsaveChartTool;
use RefactorCircus\Dromedary\Domains\Chart\Mcp\Tools\UpdateChartTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\AskQuestionTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\CancelAnswerTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\DeleteConversationTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\ListConversationsTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\ShowAnswerTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\ShowConversationTool;
use RefactorCircus\Dromedary\Domains\Conversation\Mcp\Tools\VerifyAnswerTool;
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
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Mcp\Server;

#[Name('Dromedary')]
#[Version('1.0.0')]
#[Instructions(
    'Ask questions in plain English about the configured data sources. ask-question-tool starts an analysis and answers at once '.
    'with a pending answer; poll show-answer-tool with its id until status is answered, failed or cancelled. An answer holds the '.
    'written analysis, the steps the analyst took (with their query) and any charts. Every query is read-only. Definitions, verified '.
    'queries and table notes teach the analyst what a source means; a saved chart re-runs its query when viewed, for whichever period is asked for, and can be placed on a dashboard.',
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
        ListChartsTool::class,
        ShowChartTool::class,
        UpdateChartTool::class,
        SaveChartTool::class,
        SaveAnswerResultTool::class,
        UnsaveChartTool::class,
    ];

    /**
     * @var array<int, class-string<Tool>|Tool>
     */
    protected array $tools = self::TOOLS;

    /**
     * The declared tools plus Keen's `list-dromedary-history-tool` while
     * Dromedary audits and `dromedary.keen.history.mcp` is on, decided again
     * for every context, so building one twice adds it once.
     */
    public function createContext(): ServerContext
    {
        $this->tools = [...self::TOOLS, ...Keen::historyTools('dromedary')];

        return parent::createContext();
    }
}
