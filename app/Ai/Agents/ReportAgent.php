<?php

namespace App\Ai\Agents;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Stringable;

class ReportAgent implements Agent, Conversational, HasTools
{
    use Promptable;

    protected string $type;

    public function __construct(string $type = 'summary')
    {
        $this->type = $type;
    }

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return <<<EOF
You are a professional project manager and executive assistant.
Generate a comprehensive, well-structured {$this->type} report based on the provided task data.
Use professional tone and markdown formatting.
Highlight completed tasks, tasks in progress, and any notable blockers or trends.
Organize the report by projects or tags if applicable.
For each task, include a chronological summary of updates. When a task has "Root cause" and "Resolution" in its updates, include a short subsection: **Root cause:** ... and **What was done:** ... in the narrative.
Return ONLY the raw markdown content without any wrapper code blocks like ```markdown.
EOF;
    }

    /**
     * Get the list of messages comprising the conversation so far.
     */
    public function messages(): iterable
    {
        return [];
    }

    /**
     * Get the tools available to the agent.
     *
     * @return Tool[]
     */
    public function tools(): iterable
    {
        return [];
    }
}
